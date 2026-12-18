const mysql = require('mysql2/promise');

function createPool(env = process.env) {
  return mysql.createPool({
    host: env.DB_HOST || '127.0.0.1',
    port: Number(env.DB_PORT || 3306),
    database: env.DB_NAME || 'lost_found_db',
    user: env.DB_USER || 'root',
    password: env.DB_PASSWORD || '',
    charset: 'utf8mb4',
    dateStrings: true,
    waitForConnections: true,
    connectionLimit: Number(env.DB_CONNECTION_LIMIT || 10),
    queueLimit: 0,
  });
}

module.exports = { createPool };
