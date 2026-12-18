# ClaimBack Backend

The backend is a Node.js and Express REST API using Prisma with PostgreSQL.
Neon is supported. The legacy `/backend/api.php` route remains available for
compatibility.

## Structure

- `src/` — Express app, server, database adapter, auth, and validation.
- `prisma/` — Prisma schema for users, items, matches, notifications, activity
  logs, and administrator actions.
- `scripts/` — database, administrator, cleanup, and MySQL import commands.
- `tests/` — Node.js API tests, Swagger smoke test, and Postman collection.
- `documentation/` — API and system documentation.
- `uploads/` — local uploads; production should use persistent/object storage.
- `../frontend/public/` — Swagger UI and OpenAPI specification served by Express.

## Local setup

From the repository root:

```powershell
Copy-Item backend\.env.example backend\.env
npm --prefix backend ci
npm --prefix frontend ci
npm --prefix backend run db:validate
npm --prefix frontend test
npm --prefix frontend run build
npm --prefix backend test
npm --prefix backend run build
npm --prefix backend start
```

Set `DATABASE_URL` to Neon's pooled URL, `DIRECT_URL` to its direct URL, and
`APP_SECRET` to a private random value in `backend/.env`. The actual `.env` is
ignored by Git. Never paste database credentials into chat or commit them.

The production-built website is available at `http://localhost:4000`; the API is at
`http://localhost:4000/backend/api.php`; health is at
`http://localhost:4000/backend/api.php/health`; Swagger UI is at
`http://localhost:4000/documentation/swagger.html`.

For frontend development, run `npm --prefix frontend run dev` in another
terminal and open `http://localhost:5173`.

Only run `npm run db:push` after backing up the database and reviewing the
Prisma changes. The command modifies database schema and is not run at startup.

## Deploy

See [`deploy.md`](./deploy.md) for provider-neutral Node.js deployment steps.
