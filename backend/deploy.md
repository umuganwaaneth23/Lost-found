# Deploy ClaimBack with Neon

ClaimBack uses an Express API, a separate Vite frontend, and a PostgreSQL
database hosted by Neon. Deploy both app folders to a Node.js host with Node 22
or later. This project does not require a platform-specific deployment manifest.

> **Credential warning:** A Neon password has been pasted into chat. Rotate it
> before use. Store the new pooled and direct URLs only in `backend/.env` and
> your hosting provider's private environment settings. Do not paste or commit
> them.

## Local setup

1. Copy `backend/.env.example` to `backend/.env`.
2. Set `DATABASE_URL` to Neon's pooled URL and `DIRECT_URL` to its direct URL.
3. Use a private random `APP_SECRET`.
4. From the repository root, install/build/test:

   ```powershell
   npm --prefix backend ci
   npm --prefix frontend ci --include=dev
   npm --prefix backend run db:validate
   npm --prefix frontend test
   npm --prefix frontend run build
   npm --prefix backend test
   npm --prefix backend run build
   ```

5. To run locally, start the API with `npm --prefix backend start` and the
   frontend with `npm --prefix frontend run dev` in separate terminals. Vite
   proxies `/backend` to Express. In production, Express serves the built
   frontend and Swagger UI from one origin.

## Apply the database schema

The Neon database already contains data. First create and verify a restorable
backup and inspect the existing schema. Then from `backend`, run:

```powershell
npm --prefix backend run db:push
```

This changes database structure. Do not use `--accept-data-loss` or
`--force-reset`; stop if Prisma reports a destructive or unexpected change.
No database schema push or record migration is run automatically.

## Deploy to a Node.js host

1. Connect the repository and choose Node 22 or later as the runtime.
2. Set the build command to:

   ```text
   npm --prefix backend ci && npm --prefix frontend ci --include=dev && npm --prefix frontend run build && npm --prefix backend run build
   ```

3. Set the start command to `npm --prefix backend start` and health check to
   `/backend/api.php/health`.
4. Configure rotated `DATABASE_URL` and `DIRECT_URL`, a strong `APP_SECRET`,
   and `NODE_ENV=production` in the host's private environment settings.
   Configure Cloudinary values there if hosted image storage is needed.
5. Set `CORS_ORIGIN` only if hosting the frontend on a separate domain. For a
   same-origin deployment, the default relative API URL is sufficient.
6. After reviewing and safely applying the Prisma schema, verify `/`,
   `/backend/api.php/health`, and `/documentation/swagger.html`.

The site is served from the service root. Swagger UI is available at
`https://<your-service-host>/documentation/swagger.html`.
