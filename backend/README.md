# Backend

ClaimBack's backend is a Node.js and Express REST API. It uses Prisma Client
with PostgreSQL (including Neon) and keeps the existing `/backend/api.php`
routes for compatibility.

## Structure

- `src/` — Express application, server, authentication, and validation.
- `prisma/` — Prisma data model for the six application tables.
- `scripts/` — database, administrator, and data migration commands.
- `tests/` — automated Node.js tests.
- `uploads/` — local image uploads; production should use persistent/object
  storage.

Install dependencies from the repository root with `npm ci`. Configure
`backend/.env.example` as `backend/.env`, then set `DATABASE_URL` to Neon's
pooled URL, `DIRECT_URL` to its direct URL, and `APP_SECRET` to a private value.
The actual `backend/.env` is ignored by Git and must never be committed.
`npm start` starts the API. Applying Prisma schema changes is a separate,
explicit `npm run db:push` operation.
