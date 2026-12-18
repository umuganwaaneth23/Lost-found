require('dotenv').config();
const fs = require('node:fs/promises');
const path = require('node:path');
const mysql = require('mysql2/promise');
const { createSslOptions } = require('../src/db');

async function main() {
  const connection = await mysql.createConnection({
    host: process.env.DB_HOST || '127.0.0.1',
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || '',
    ssl: createSslOptions(process.env),
    charset: 'utf8mb4',
    multipleStatements: true,
  });

  try {
    const schema = await fs.readFile(path.resolve(__dirname, '..', 'database', 'lost_found_db.sql'), 'utf8');
    await connection.query(schema);
    process.stdout.write('Database lost_found_db imported successfully.\n');
  } finally {
    await connection.end();
  }
}

main().catch((error) => {
  process.stderr.write(`Database setup failed: ${error.message}\n`);
  process.exitCode = 1;
});
