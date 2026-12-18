# Deploy ClaimBack with Neon

The Render Blueprint is `backend/render.yaml`. It deploys the Node.js/Express
API and builds the separate Vite frontend. Neon hosts PostgreSQL; Render does
not create or alter the database.

> **Credential warning:** A Neon password has been pasted into chat. Rotate it
> before use. Store the new pooled and direct URLs only in `backend/.env` and
> Render environment settings. Do not paste or commit them.

## Local setup

1. Copy `backend/.env.example` to `backend/.env`.
2. Set `DATABASE_URL` to Neon's pooled URL and `DIRECT_URL` to its direct URL.
3. Use a private random `APP_SECRET`.
4. From the repository root, install/build/test:

   ```powershell
   npm --prefix backend ci
   npm --prefix frontend ci
   npm --prefix backend run db:validate
   npm --prefix frontend test
   npm --prefix frontend run build
   npm --prefix backend test
   npm --prefix backend run build
   ```

5. To run locally, start the API with `npm start --prefix backend` and start
   Vite with `npm run dev --prefix frontend`. Vite proxies `/backend` to Express.
   The production Express server serves the built frontend and Swagger UI from
   one origin.

## Apply the database schema

The Neon database already contains data. First create and verify a restorable
backup and inspect the existing schema. Then from `backend`, run:

```powershell
npm run db:push
```

This changes database structure. Do not use `--accept-data-loss` or
`--force-reset`; stop if Prisma reports a destructive or unexpected change.
No database schema push or record migration is run automatically.

## Deploy on Render

1. Push the `backend` and `frontend` folders to the connected Git repository.
2. Create a Blueprint and set its file path to `backend/render.yaml`.
3. Add the rotated Neon pooled URL as `DATABASE_URL` and direct URL as
   `DIRECT_URL` in the Render service's secret environment variables.
4. Set `CORS_ORIGIN` only if a separately hosted frontend needs cross-origin
   API access. Deploy. The build compiles the frontend and backend; Express
   serves the UI, Swagger UI, and API from the same origin.
5. After the reviewed schema is applied, verify `/backend/api.php/health`,
   `/documentation/swagger.html`, login, and role-based pages.

The Swagger UI URL is
`https://<your-service-name>.onrender.com/documentation/swagger.html`.
The app's frontend is at the service root.
