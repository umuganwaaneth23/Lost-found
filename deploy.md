# Online deployment guide

This guide deploys ClaimBack to an **Ubuntu VPS** using Docker Compose and Nginx.
A domain is optional for initial testing by IP; HTTPS with a domain is
recommended before accepting real user accounts or data. It assumes you can use
GitHub and SSH. It is not a guide for shared hosting/cPanel; those environments
generally do not support this Docker setup.

The Node.js container is bound to `127.0.0.1` only, and MySQL is not published
to the internet. Nginx serves the application on port 80; add HTTPS when you
have a domain pointed at the VPS.

## 1. Prepare the VPS

1. Create an Ubuntu 22.04 or 24.04 VPS with at least 2 GB RAM and enough disk
   space for the database, uploaded images, and backups.
2. Use a normal server account with `sudo` access. Configure SSH key access;
   avoid enabling password login or direct root login if your provider allows
   you to disable them.

In the VPS provider's firewall, allow inbound SSH on your configured SSH port
(normally 22) and HTTP (80). Allow HTTPS (443) now or when you later add a
domain. Do not open MySQL (3306) or the application port (8080) to the internet.

## 2. Upload the project to GitHub

The recommended upload path is to push the project to GitHub, then clone it
onto the VPS. From PowerShell on your development computer:

```powershell
Set-Location C:\xampp1\htdocs\Lost-found
git status --short
```

Confirm that `.env` and `.env.docker` are not staged or tracked. They contain
secrets and must never be uploaded. The repository ignores these files, but
check before continuing. This command should print nothing:

```powershell
git ls-files .env .env.docker
```

If it prints either filename, stop and remove that file from Git tracking before
uploading. If a real secret was ever committed, rotate it; deleting it from the
latest commit does not remove it from Git history. Add and push the deployment
files and application changes:

```powershell
git add Dockerfile compose.yaml .dockerignore .env.docker.example .gitignore README.md deploy.md package.json package-lock.json src scripts tests\node tests\api_smoke_test.ps1 documentation\openapi.json
git status
git commit -m "Prepare project for online deployment"
git branch --show-current
git push origin main
```

If `git branch --show-current` prints something other than `main`, use that
branch name in the `git push` command instead. If the GitHub repository is
private, configure SSH-key access for the VPS before cloning it.

## 3. Install server software

Connect from PowerShell, replacing the placeholders with your server account
and IP address:

```powershell
ssh <server-user>@<server-ip>
```

On the VPS, install Git and Nginx:

```bash
sudo apt update
sudo apt install -y ca-certificates curl git nginx
```

Install Docker Engine and the Compose plugin from Docker's official Ubuntu
repository:

```bash
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}") stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
docker --version
docker compose version
```

The commands below use `sudo docker compose`, so you do not need to add your
account to the privileged `docker` group.

If UFW is enabled, allow SSH before enabling the firewall, then allow web
traffic:

```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw enable
sudo ufw status
```

If SSH uses a non-default port, allow that port instead of `22/tcp` before
enabling UFW. Allow `443/tcp` later if you add HTTPS. Also keep the
provider-level firewall rules from Step 1 in sync.

## 4. Download the project onto the VPS

Create an application directory and clone the GitHub repository:

```bash
sudo mkdir -p /opt/claimback
sudo chown "$USER":"$USER" /opt/claimback
git clone https://github.com/umuganwaaneth23/Lost-found.git /opt/claimback
cd /opt/claimback
```

If the repository is private, use the SSH clone URL after setting up a
read-only deploy key for the repository. Do not put a GitHub access token in a
clone URL or shell command. The SSH clone command is:

```bash
git clone git@github.com:umuganwaaneth23/Lost-found.git /opt/claimback
```

Confirm the required deployment files are present:

```bash
ls -la
```

You should see `Dockerfile`, `compose.yaml`, `.env.docker.example`,
`package.json`, and the `database` directory.

## 5. Configure production secrets

Create the server-only environment file and restrict its permissions:

```bash
cp .env.docker.example .env.docker
chmod 600 .env.docker
nano .env.docker
```

Set these values in `.env.docker`:

| Variable | Value |
| --- | --- |
| `DB_HOST` | Keep as `db` |
| `DB_PORT` | Keep as `3306` |
| `DB_NAME` | Keep as `lost_found_db`, unless you intentionally change the database name |
| `DB_USER` | Keep as `claimback`, unless you intentionally change the database user |
| `DB_PASSWORD` | Replace with a long, unique database password |
| `MYSQL_ROOT_PASSWORD` | Replace with a different long, unique password |
| `APP_SECRET` | Replace with a long, random signing secret |
| `APP_ENV` | Keep as `production` |
| `APP_PORT` | Keep as `8080`; this is bound to localhost, not exposed publicly |
| `ADMIN_EMAIL` | Set the real administrator sign-in email |
| `ADMIN_PHONE` | Set the administrator phone number |
| `ADMIN_PASSWORD` | Replace with a strong, unique administrator password |

Generate random hexadecimal secrets on the VPS with `openssl rand -hex 32`.
Run it separately for the database password, MySQL root password, and
`APP_SECRET`; do not reuse values. Generate and safely record a strong
administrator password. Replace every `replace-with-...` placeholder before
starting the services. Keep `.env.docker` only on the server and never commit
or share it.

Check that Git will ignore the server environment file:

```bash
git check-ignore -v .env.docker
```

## 6. Start the application and initialize the administrator

Build and start the application and database:

```bash
sudo docker compose --env-file .env.docker up --build -d
sudo docker compose --env-file .env.docker ps
```

Wait until the database reports healthy. If a service is not running, inspect
its logs:

```bash
sudo docker compose --env-file .env.docker logs --tail=100 app db
```

The schema in `database/lost_found_db.sql` is loaded automatically the first
time the database volume is created. Create the first administrator using the
values from `.env.docker`:

```bash
sudo docker compose --env-file .env.docker exec app npm run admin:create
```

On your development computer, set `ADMIN_EMAIL` and `ADMIN_PASSWORD` to the
same values in `.env.docker` before running `tests\api_smoke_test.ps1`, or pass
them as script parameters.

The app's internal HTTP port is available only on the VPS itself. You can check
the health endpoint locally on the VPS:

```bash
curl --fail http://127.0.0.1:8080/backend/api.php/health
```

## 7. Make it reachable by the server IP

Create an Nginx site:

```bash
sudo nano /etc/nginx/sites-available/claimback
```

For initial testing without a domain, add:
```nginx
server {
    listen 80;
    server_name _;

    client_max_body_size 6m;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

Enable the site and check the Nginx configuration:

```bash
sudo ln -s /etc/nginx/sites-available/claimback /etc/nginx/sites-enabled/claimback
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

Open the health check using your VPS public IP:

```bash
http://<server-ip>/backend/api.php/health
```

This initial IP setup uses plain HTTP, which does not encrypt passwords, tokens,
or personal data. Use it only to confirm the demo works with test accounts and
fake data. Do not invite real users or send real credentials until HTTPS is
enabled.

## 8. Optional: enable HTTPS when you have a domain

To securely accept real users, obtain a domain or subdomain and point its `A`
record to the VPS public IPv4 address. Configure an `AAAA` record only if IPv6
works on your VPS. Wait for DNS to resolve. Install Certbot:
```bash
sudo apt update
sudo apt install -y certbot python3-certbot-nginx
```

Edit `/etc/nginx/sites-available/claimback` and replace `server_name _;` with
the domain name, for example `server_name claimback.example.com;`. Test and
reload Nginx:
```bash
sudo nginx -t
sudo systemctl reload nginx
```

Request a Let's Encrypt certificate, replacing the example hostname:
```bash
sudo certbot --nginx -d claimback.example.com -d www.claimback.example.com
```

If you do not have a `www` DNS record, omit `-d www.claimback.example.com`.
Follow Certbot's prompts and choose the option to redirect HTTP to HTTPS. Test
automatic certificate renewal:

```bash
sudo certbot renew --dry-run
```

## 9. Verify the deployment

Open the health endpoint and Swagger UI using the VPS IP for an HTTP test, or
your domain with HTTPS after completing the previous step:

- Health check: `http://<server-ip>/backend/api.php/health`
- Swagger UI: `http://<server-ip>/documentation/swagger.html`

The health response should report the service as operational and the database
as connected. In Swagger, use **Authorize** and enter the administrator's
access token after logging in through the API. Confirm the site redirects
HTTP to HTTPS once HTTPS is enabled, and that an uploaded image can be opened
from its returned `image_path`.

## 10. Routine updates and data safety

To deploy a later change, push it to GitHub, then on the VPS:

```bash
cd /opt/claimback
git pull
sudo docker compose --env-file .env.docker up --build -d
sudo docker compose --env-file .env.docker ps
```

The database and uploaded images are stored in Docker volumes. Back up the
database and uploaded images regularly and store backups somewhere other than
this VPS. Never use `docker compose down -v` for a normal update: it deletes
the volumes, including the database and uploaded images. The SQL initialization
file only runs when the database volume is first created.

Useful diagnostics:

```bash
sudo docker compose --env-file .env.docker logs --tail=100
sudo systemctl status nginx
sudo nginx -t
```

For problems, check the VPS and provider firewalls, DNS records, Nginx
`server_name`, `.env.docker` values, and Docker service logs. Keep the operating
system and Docker images updated, and do not expose port 3306 or 8080 publicly.
