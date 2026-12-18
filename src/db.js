const mysql = require('mysql2/promise');

function createSslOptions(env = process.env) {
  if (env.DB_SSL !== 'true') return undefined;

  const options = { rejectUnauthorized: true };
  if (env.DB_SSL_CA) options.ca = env.DB_SSL_CA.replace(/\\n/g, '\n');
  return options;
}

function createPool(env = process.env) {
  return mysql.createPool({
    host: env.DB_HOST || '127.0.0.1',
    port: Number(env.DB_PORT || 3306),
    database: env.DB_NAME || 'lost_found_db',
    user: env.DB_USER || 'root',
    password: env.DB_PASSWORD || '',
    ssl: createSslOptions(env),
    charset: 'utf8mb4',
    dateStrings: true,
    waitForConnections: true,
    connectionLimit: Number(env.DB_CONNECTION_LIMIT || 10),
    queueLimit: 0,
  });
}

module.exports = { createPool, createSslOptions };
