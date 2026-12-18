require('dotenv').config();
const path = require('node:path');
const { createApp } = require('./app');
const { createPool } = require('./db');

const pool = createPool();
const app = createApp({
  pool,
  secret: process.env.APP_SECRET,
  appEnv: process.env.APP_ENV,
  uploadsDir: process.env.UPLOAD_DIR || path.resolve(__dirname, '..', 'backend', 'uploads'),
});
const port = Number(process.env.PORT || 3000);
const server = app.listen(port, '0.0.0.0', () => {
  process.stdout.write(`ClaimBack Node.js API listening on port ${port}\n`);
});

for (const signal of ['SIGINT', 'SIGTERM']) {
  process.once(signal, () => {
    server.close(async () => {
      await pool.end();
      process.exit(0);
    });
  });
}
