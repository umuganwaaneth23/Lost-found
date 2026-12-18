# ClaimBack

ClaimBack is a Node.js/MySQL REST API for reporting lost and found items. It
retains the legacy `/backend/api.php` URL so existing clients continue to
work; no PHP runtime is required.

## Run locally

Requirements: Node.js 22 or later and MySQL.

1. Copy `.env.example` to `.env` and set your MySQL connection values and a
   private `APP_SECRET`.
2. Install dependencies:
   `npm install`
3. Create the database tables:
   `npm run db:init`
4. Create an administrator:
   `npm run admin:create`
   The local default is `admin@claimback.local` / `AdminPass123`. Set
   `ADMIN_EMAIL`, `ADMIN_PHONE`, and `ADMIN_PASSWORD` in `.env` to override it.
5. Start the API:
   `npm start`

The local API is at `http://localhost:3000/backend/api.php`; health is at
`http://localhost:3000/backend/api.php/health`, and Swagger UI is at
`http://localhost:3000/documentation/swagger.html`.

Never use the local default administrator credentials in production. Never
commit `.env` or production secrets.

## Deploy on Render

Follow [deploy.md](deploy.md) to connect the repository to Render and configure
the required MySQL database. Render's managed database is PostgreSQL, so this
MySQL application needs an external MySQL-compatible database unless it is
migrated to PostgreSQL. Render's free web service also has temporary file
storage; use a paid persistent disk to retain uploaded images.

## Checks

```sh
npm test
npm run build
```
