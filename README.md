# ClaimBack

ClaimBack is a Node.js API using Prisma and PostgreSQL for reporting lost and
found items.
It retains the legacy `/backend/api.php` URL so existing clients continue to
work; no PHP runtime is required.

## Run locally

Requirements: Node.js 22 or later and PostgreSQL (Neon is supported).

1. Copy `backend/.env.example` to `backend/.env` and set `DATABASE_URL` to Neon's pooled URL,
   `DIRECT_URL` to its direct URL, and a private `APP_SECRET`.
2. Install dependencies:
   `npm ci`
3. Generate Prisma Client:
   `npm run db:generate`
4. Review the current database and back it up before applying schema changes:
   `npm run db:push`
   Do not run this against a populated database until you have reviewed the
   proposed changes and confirmed the backup is restorable.
5. Create an administrator:
   `npm run admin:create`
   Set `ADMIN_EMAIL`, `ADMIN_PHONE`, and `ADMIN_PASSWORD` in `backend/.env`.
6. Start the API:
   `npm start`

The local API is at `http://localhost:3000/backend/api.php`; health is at
`http://localhost:3000/backend/api.php/health`, and Swagger UI is at
`http://localhost:3000/documentation/swagger.html`.

For Docker Compose with a new local database, copy `.env.docker.example` to
`.env.docker`, edit its passwords, and run:

```sh
docker compose up -d db
docker compose run --rm app npm run db:push
docker compose up -d app
```

Never use the local default administrator credentials in production. Never
commit `backend/.env` or production secrets.

## Deploy on Render

The [deployment guide](deploy.md) covers deploying the API with Neon. Configure
the pooled and direct Neon URLs as environment secrets on the hosting service.
Do not commit either URL or run Prisma schema commands before backing up and
reviewing the target database.

## Checks

```sh
npm test
npm run build
```
