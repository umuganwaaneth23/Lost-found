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

## Deploy to an Ubuntu VPS

The project includes Docker Compose for running the Node.js API and MySQL with
persistent database and image-upload storage. Follow [deploy.md](deploy.md) for
the VPS setup, upload steps, security settings, optional domain/HTTPS setup, and
updates. A domain is not required for initial testing by server IP, but public
HTTP is not encrypted; use HTTPS before sending real passwords or user data.

Quick start after copying `.env.docker.example` to `.env.docker` and replacing
all example secrets:

```sh
docker compose --env-file .env.docker up --build -d
docker compose --env-file .env.docker exec app npm run admin:create
```

The API health check is `http://localhost:8080/backend/api.php/health`; Swagger
UI is at `http://localhost:8080/documentation/swagger.html`. Change `APP_PORT`
in `.env.docker` to use another host port.

MySQL is not exposed directly to the host. The database and uploaded images use
persistent Docker volumes. The SQL schema is imported automatically only when
the database volume is first created. Do not run `docker compose down -v`
unless you intend to permanently delete that database and its uploaded data.

## Checks

```sh
npm test
npm run build
```
