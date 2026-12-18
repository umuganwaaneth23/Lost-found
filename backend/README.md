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
Set-Location backend
npm ci
npm run db:validate
npm test
npm run build
npm start
```

Set `DATABASE_URL` to Neon's pooled URL, `DIRECT_URL` to its direct URL, and
`APP_SECRET` to a private random value in `backend/.env`. The actual `.env` is
ignored by Git. Never paste database credentials into chat or commit them.

The API is available at `http://localhost:3000/backend/api.php`; health is at
`http://localhost:3000/backend/api.php/health`; Swagger UI is at
`http://localhost:3000/documentation/swagger.html`.

Only run `npm run db:push` after backing up the database and reviewing the
Prisma changes. The command modifies database schema and is not run at startup.

For Docker Compose with a new local database, copy
`.env.docker.example` to `.env.docker`, edit its placeholder passwords, then
run from the `backend` directory:

```powershell
docker compose --env-file .env.docker up -d db
docker compose --env-file .env.docker run --rm app npm run db:push
docker compose --env-file .env.docker up -d app
```

## Deploy

The Render Blueprint is `backend/render.yaml`; the deployment guide is
[`deploy.md`](./deploy.md). In Render, select that Blueprint file path. Set
`DATABASE_URL` and `DIRECT_URL` as Render secrets. The service-only Blueprint
does not create or alter a database.
