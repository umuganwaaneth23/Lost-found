# Deploy ClaimBack on Render

This guide deploys the Node.js API as a Render Web Service. You will need a
GitHub account and a MySQL database that Render can reach.

> **Database requirement:** ClaimBack currently uses MySQL. Render's managed
> relational database is PostgreSQL, which this application cannot use without
> a database-driver and schema migration. Do not create a Render Postgres
> database for this version. Use an external MySQL-compatible provider, or ask
> for a PostgreSQL migration before continuing.

> **Free-plan limitations:** Render's free web service can spin down after
> inactivity, causing a slow first request. Its filesystem is temporary, so
> uploaded images are lost on restart or redeploy. Free services are intended
> for testing, not production. A persistent disk for uploads requires a paid
> web service. Check Render's [current free-plan limits](https://render.com/docs/free)
> and [pricing](https://render.com/pricing).

## 1. Push the project to GitHub

The Node.js migration is committed locally. This Render guide and its TLS
settings may still be uncommitted. From PowerShell in the project folder, save
those updates and push the `main` branch:

```powershell
Set-Location C:\xampp1\htdocs\Lost-found
git status --short
git add README.md deploy.md .env.example .env.docker.example src/db.js scripts/setup-database.js tests/node/app.test.js
git commit -m "Prepare Render deployment"
git push origin main
```

If your current branch is not `main`, push that branch instead. Never add
`.env` or `.env.docker` to Git; they contain credentials. Render will build
from the pushed GitHub commit after you connect the repository.

## 2. Create and prepare a MySQL database

Render does not provide a managed MySQL database. Choose a MySQL-compatible
database provider that:

- allows connections from your Render service;
- provides a hostname, port, database name, username, and password;
- grants a database administrator permission to create `lost_found_db` and
  its tables; and
- supports MySQL TLS connections from your Render service.

ClaimBack supports TLS with certificate verification. Set `DB_SSL=true`; if
your provider supplies a custom CA certificate, also set `DB_SSL_CA` to that
certificate. Do not disable certificate verification to work around connection
errors.

To initialize the schema and create the first administrator, use your computer
to connect to the database. In PowerShell:

```powershell
Copy-Item .env.example .env
notepad .env
```

Set the MySQL connection values in `.env`:

```dotenv
DB_HOST=your-mysql-host
DB_PORT=3306
DB_NAME=lost_found_db
DB_USER=your-mysql-user
DB_PASSWORD=your-mysql-password
DB_SSL=true
DB_SSL_CA=
APP_SECRET=replace-with-a-long-random-secret
APP_ENV=local
ADMIN_EMAIL=your-admin-email
ADMIN_PHONE=your-admin-phone
ADMIN_PASSWORD=replace-with-a-strong-password
```

The database user used for initialization must be allowed to create the
`lost_found_db` database. In the project folder, run:

```powershell
npm ci
npm run db:init
npm run admin:create
```

If the database provider restricts incoming connections, follow its allowlist
instructions for both your temporary setup connection and the Render service.
Do not expose MySQL to all internet addresses. Keep `.env` private and do not
commit it. The administrator credentials above are for initializing the
account; save them securely.

## 3. Create the Render Web Service

1. Sign in at [Render](https://dashboard.render.com/).
2. Select **New + → Web Service** and connect your GitHub account.
3. Choose the `Lost-found` repository and the branch you pushed.
4. Configure the service:

   | Setting | Value |
   | --- | --- |
   | Name | `claimback-api` (or another available name) |
   | Language/runtime | Node |
   | Build command | `npm ci` |
   | Start command | `npm start` |
   | Health check path | `/backend/api.php/health` |

5. Choose a plan. The Free plan is suitable for a demo, with the limitations
   described above. Choose a paid plan if the service must stay warm or store
   uploaded images on a Render disk.
6. Select **Create Web Service** and wait for the first deploy to finish.

The service binds to Render's `PORT` environment variable automatically.
Do not set a fixed port in the Render dashboard.

## 4. Set Render environment variables

Open the service in the Render dashboard, then go to **Environment** and add:

| Key | Value |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_SECRET` | A new, long, random secret; do not reuse a database password |
| `DB_HOST` | Hostname supplied by your MySQL provider |
| `DB_PORT` | Port supplied by your MySQL provider, usually `3306` |
| `DB_NAME` | `lost_found_db` |
| `DB_USER` | MySQL username |
| `DB_PASSWORD` | MySQL password |
| `DB_SSL` | `true` |
| `DB_SSL_CA` | The CA certificate from your provider, if one is required; otherwise leave unset |

Generate a signing secret locally with Node.js:

```powershell
node -e "console.log(require('node:crypto').randomBytes(32).toString('hex'))"
```

Use the database provider's documented hostname and credentials. Do not put
`MYSQL_ROOT_PASSWORD` or `APP_PORT` in Render; those are only for the optional
Docker Compose setup. If you enter `DB_SSL_CA`, paste the provider's CA
certificate into that value. Click **Save, rebuild, and deploy** after changing
the variables.

## 5. Keep uploaded images between deploys (paid service)

Without persistent storage, uploaded images disappear when Render restarts or
redeploys the service. To preserve them:

1. Upgrade the Web Service to a plan that supports persistent disks.
2. In the service's **Disks** settings, add a disk mounted at `/var/data`.
3. Add this environment variable:

   | Key | Value |
   | --- | --- |
   | `UPLOAD_DIR` | `/var/data/uploads` |

4. Save and redeploy. The app creates the `uploads` directory if it does not
   exist.

See Render's [persistent disk guide](https://render.com/docs/disks). A free web
service cannot use a persistent disk; for a free demo, assume uploaded images
may be lost.

## 6. Verify the deployment

Render assigns the service a URL such as
`https://claimback-api.onrender.com` and provides HTTPS automatically. Open:

- Health: `https://<your-service-name>.onrender.com/backend/api.php/health`
- Swagger UI: `https://<your-service-name>.onrender.com/documentation/swagger.html`

The health response should say the API is operational and the database is
connected. Log in with the administrator account you created, then use its
token in Swagger's **Authorize** dialog.

## 7. Deploy updates

After you push a change to the connected GitHub branch, Render automatically
builds and deploys it. Check the service's **Events** and **Logs** pages if a
deploy fails. Do not delete the external database when redeploying the API.

Useful Render references:

- [Web Services](https://render.com/docs/web-services)
- [Health checks](https://render.com/docs/health-checks)
- [Free plan limitations](https://render.com/docs/free)
