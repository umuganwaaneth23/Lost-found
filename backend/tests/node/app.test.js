const test = require('node:test');
const assert = require('node:assert/strict');
const { createApp } = require('../../src/app');
const {
  checkDatabaseConnection,
  createPostgresPoolConfig,
  createPrismaAdapter,
  createPostgresSslOptions,
  postgresPlaceholders,
} = require('../../src/db');

test('API health route is wired under the legacy API prefix', async (t) => {
  const app = createApp({
    pool: {
      execute: async () => [[], []],
      query: async () => [[], []],
    },
    secret: 'test-secret',
    appEnv: 'test',
  });
  const server = app.listen(0);
  await new Promise((resolve) => server.once('listening', resolve));
  t.after(() => new Promise((resolve, reject) => {
    server.close((error) => (error ? reject(error) : resolve()));
  }));
  const { port } = server.address();

  const response = await fetch(`http://127.0.0.1:${port}/backend/api.php/health`);
  assert.equal(response.status, 200);
  assert.equal((await response.json()).status, 'operational');

  const swaggerResponse = await fetch(`http://127.0.0.1:${port}/documentation/swagger.html`);
  assert.equal(swaggerResponse.status, 200);
  assert.match(await swaggerResponse.text(), /openapi\.json/);
  const openApiResponse = await fetch(`http://127.0.0.1:${port}/documentation/openapi.json`);
  assert.equal(openApiResponse.status, 200);
  const openApi = await openApiResponse.json();
  assert.ok(openApi.paths['/auth/login']);
});

test('registration can be held closed while the database is being migrated', async (t) => {
  const app = createApp({
    pool: {
      execute: async () => {
        throw new Error('registration should not query the database while disabled');
      },
      query: async () => [[], []],
    },
    secret: 'test-secret',
    appEnv: 'test',
    registrationEnabled: false,
  });
  const server = app.listen(0);
  await new Promise((resolve) => server.once('listening', resolve));
  t.after(() => new Promise((resolve, reject) => {
    server.close((error) => (error ? reject(error) : resolve()));
  }));
  const { port } = server.address();

  const response = await fetch(`http://127.0.0.1:${port}/backend/api.php/auth/register`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({}),
  });
  assert.equal(response.status, 503);
  assert.equal((await response.json()).message, 'Registration is temporarily disabled.');
});

test('CORS only reflects configured frontend origins', async (t) => {
  const app = createApp({
    pool: {
      execute: async () => [[], []],
      query: async () => [[], []],
    },
    secret: 'test-secret',
    appEnv: 'test',
    corsOrigin: 'https://app.example',
  });
  const server = app.listen(0);
  await new Promise((resolve) => server.once('listening', resolve));
  t.after(() => new Promise((resolve, reject) => {
    server.close((error) => (error ? reject(error) : resolve()));
  }));
  const { port } = server.address();

  const allowed = await fetch(`http://127.0.0.1:${port}/backend/api.php/health`, {
    headers: { Origin: 'https://app.example' },
  });
  assert.equal(allowed.headers.get('access-control-allow-origin'), 'https://app.example');

  const denied = await fetch(`http://127.0.0.1:${port}/backend/api.php/health`, {
    headers: { Origin: 'https://untrusted.example' },
  });
  assert.equal(denied.headers.get('access-control-allow-origin'), null);
});

test('production configuration refuses to start without an application signing secret', () => {
  assert.throws(
    () => createApp({ pool: { execute() {} }, appEnv: 'production' }),
    /APP_SECRET must be set/,
  );
});

test('PostgreSQL TLS verifies certificates and accepts a provider CA', () => {
  assert.equal(createPostgresSslOptions({ PG_SSL: 'false' }), undefined);
  assert.deepEqual(createPostgresSslOptions({
    PG_SSL: 'true',
    PG_SSL_CA: '-----BEGIN CERTIFICATE-----\\nCA DATA\\n-----END CERTIFICATE-----',
  }), {
    rejectUnauthorized: true,
    ca: '-----BEGIN CERTIFICATE-----\nCA DATA\n-----END CERTIFICATE-----',
  });
});

test('PostgreSQL query placeholders are numbered in order', () => {
  assert.equal(postgresPlaceholders('SELECT * FROM users WHERE email = ? AND user_id = ?'), 'SELECT * FROM users WHERE email = $1 AND user_id = $2');
});

test('Prisma adapter preserves query results and normalizes PostgreSQL values', async () => {
  const calls = [];
  const prisma = {
    $queryRawUnsafe: async (sql, ...parameters) => {
      calls.push({ sql, parameters });
      return [{
        user_id: 17n,
        item_date: new Date('2026-01-02T00:00:00.000Z'),
        created_at: new Date('2026-01-02T03:04:05.000Z'),
      }];
    },
    $executeRawUnsafe: async (sql, ...parameters) => {
      calls.push({ sql, parameters });
      return 1;
    },
    $disconnect: async () => {},
  };
  const adapter = createPrismaAdapter(prisma);

  const [rows] = await adapter.execute(
    'INSERT INTO users (user_id) VALUES (?) RETURNING user_id',
    [17],
  );

  assert.deepEqual(calls[0], {
    sql: 'INSERT INTO users (user_id) VALUES ($1) RETURNING user_id',
    parameters: [17],
  });
  assert.deepEqual(rows[0], {
    user_id: 17,
    item_date: '2026-01-02',
    created_at: '2026-01-02 03:04:05',
  });
});

test('database startup check verifies every required application table', async () => {
  const calls = [];
  const prisma = {
    $queryRawUnsafe: async (sql, ...parameters) => {
      calls.push({ sql, parameters });
      return [];
    },
    $disconnect: async () => {},
  };
  const adapter = createPrismaAdapter(prisma);
  await checkDatabaseConnection(adapter);

  assert.deepEqual(calls.map(({ sql }) => sql), [
    'SELECT 1 FROM "users" LIMIT 0',
    'SELECT 1 FROM "items" LIMIT 0',
    'SELECT 1 FROM "matches" LIMIT 0',
    'SELECT 1 FROM "notifications" LIMIT 0',
    'SELECT 1 FROM "activity_logs" LIMIT 0',
    'SELECT 1 FROM "admin_actions" LIMIT 0',
  ]);
});

test('Neon connection strings enable channel binding in node-postgres', () => {
  const config = createPostgresPoolConfig({
    DATABASE_URL: 'postgresql://user:pass@example.neon.tech/db?sslmode=require&channel_binding=require',
  });

  assert.equal(config.enableChannelBinding, true);
  assert.equal(new URL(config.connectionString).searchParams.has('channel_binding'), false);
});
