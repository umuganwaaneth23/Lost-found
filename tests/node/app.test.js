const test = require('node:test');
const assert = require('node:assert/strict');
const { createApp } = require('../../src/app');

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
});

test('production configuration refuses to start without an application signing secret', () => {
  assert.throws(
    () => createApp({ pool: { execute() {} }, appEnv: 'production' }),
    /APP_SECRET must be set/,
  );
});
