# Deploy ClaimBack with Neon

The Render Blueprint in `render.yaml` deploys the Node.js API only. Neon is the
database provider; the Blueprint does not create or alter a database.

> **Credential warning:** A Neon connection string was shared in chat. Rotate
> that database password in Neon before using it, then update only your local
> `.env` and Render environment variables. Never commit or paste the replacement
> URL into chat.

## 1. Protect the existing Neon data

The Neon database already contains data. This guide does not copy, reset, or
push anything to that database. Before applying the Prisma schema, make a
recoverable backup or create a Neon branch and confirm you can restore it.

The Prisma schema is [schema.prisma](./backend/prisma/schema.prisma). Review it
against the existing Neon tables before applying changes. `prisma db push` can
change database structure; if Prisma reports a data-loss warning or an
unexpected change, cancel and get the schema reviewed. Do not use
`--accept-data-loss` or `--force-reset`.

## 2. Configure Prisma locally

Copy `backend/.env.example` to `backend/.env`. Set:

- `DATABASE_URL` to Neon's pooled URL (the host includes `-pooler`) for the API.
- `DIRECT_URL` to Neon's direct, non-pooler URL for Prisma CLI commands. If not
  set, Prisma uses `DATABASE_URL`.
- `APP_SECRET` to a new, private random value.

Keep `backend/.env` out of Git. Then run these commands from the project directory:

```powershell
npm ci
npm run db:validate
npm test
npm run build
```

After you have a backup and have reviewed the schema changes, you can apply the
Prisma schema manually:

```powershell
npm run db:push
```

This command connects to Neon and changes its schema. It is intentionally not
run automatically during startup or deployment.

## 3. Push the application to GitHub

From PowerShell in the project folder:

```powershell
git status --short
git add .env.example .env.docker.example .gitignore README.md deploy.md Dockerfile compose.yaml package.json package-lock.json prisma.config.ts backend frontend render.yaml documentation tests
git status
git commit -m "Use Prisma with Neon PostgreSQL"
git push origin main
```

If your branch is not `main`, use its name in the push command. Do not stage
`.env`, `.env.docker`, or database backups; they can contain credentials or
personal data.

## 4. Deploy the Render Blueprint

1. Sign in to [Render](https://dashboard.render.com/).
2. Select **New + → Blueprint**.
3. Connect the GitHub repository and choose the branch containing `render.yaml`.
4. Set `DATABASE_URL` to the rotated Neon pooled URL and `DIRECT_URL` to the
   Neon direct URL in the Render environment settings. Both are secret values
   and are intentionally not stored in `render.yaml`.
5. Confirm the Blueprint deploy. It creates a free Node.js Web Service in the
   Frankfurt region and generates `APP_SECRET`.

The service checks database connectivity at startup but does not apply schema
changes. Complete the reviewed `db:push` step before using API operations that
read or write application tables. Public registration remains disabled by
default; after verifying the API, change `REGISTRATION_ENABLED` to `true` in
Render's environment settings and redeploy.

## 5. Verify through Swagger UI

After deployment, Render provides a URL similar to
`https://claimback-api.onrender.com`. Open:

- Swagger UI: `https://<your-service-name>.onrender.com/documentation/swagger.html`
- Health: `https://<your-service-name>.onrender.com/backend/api.php/health`

In Swagger UI:

1. Run `GET /health`; it should return `200` and report `database: connected`.
2. Run `POST /auth/login` with an existing test account.
3. Copy only the returned token into **Authorize**; Swagger adds the `Bearer`
   prefix.
4. Try `GET /auth/profile` and, with an administrator account,
   `GET /admin/dashboard`.
5. To test creating a report, point a test service at a separate Neon branch,
   sign in as a test `NORMAL_USER`, and use the example body for
   `POST /user/found-items`. Verify the `201` response and the report with
   `GET /user/found-items`, then remove it with
   `DELETE /user/found-items/{id}`. Do not run write tests against production
   records.

The automated tests verify the Swagger page and OpenAPI document are served,
along with API behavior using test adapters. They do not connect to your Neon
database or replace the live Swagger checks above.

## 6. Images and ongoing updates

Render's free service filesystem is temporary, so uploaded images may not
survive restarts or redeploys. Keep independent image backups or use persistent
storage/object storage before relying on image uploads.

Push later code changes to the connected GitHub branch; Render automatically
builds and deploys them. Back up Neon regularly before applying any future
Prisma schema changes.

Useful references:

- [Render Blueprints](https://render.com/docs/blueprint-spec)
- [Neon connection strings](https://neon.tech/docs/connect/connect-from-any-app)
- [Prisma db push](https://www.prisma.io/docs/orm/reference/prisma-cli-reference#db-push)
