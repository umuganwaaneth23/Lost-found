# Existing technology stack

- **Language/runtime:** PHP. The Docker image pins PHP 8.2 with Apache.
  Functions such as `str_starts_with` and `str_contains` require PHP 8.0 or
  newer.
- **Web server/routing:** Apache (`php:8.2-apache` in Docker); PHP scripts
  dispatch REST routes. `backend/.htaccess` enables rewrite rules and forwards
  the Authorization header.
- **Database:** MySQL, accessed through PDO and `pdo_mysql`; Docker Compose
  currently specifies MySQL 8.4. The schema uses InnoDB and `utf8mb4`.
- **Other PHP extensions:** `mbstring` for case-insensitive matching and
  `fileinfo` for upload MIME detection.
- **Authentication:** custom HS256 bearer tokens using HMAC; passwords use
  PHP `password_hash` / `password_verify`.
- **Configuration:** root `.env` plus process environment variables. Relevant
  keys include `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`,
  `APP_SECRET`, and `APP_ENV`.
- **Uploads:** image files are stored under `backend/uploads`; the API accepts
  JPEG, PNG, and WebP files up to 5 MB.
- **API documentation/testing:** OpenAPI 3.0.3, Swagger UI, a Postman
  collection, and a PowerShell smoke test.
- **Build/dependency tooling:** no Composer manifest or external PHP package
  manifest is present. The Docker image installs the PHP extensions directly.

The codebase does not currently contain a Node.js or Python application
runtime or dependency manifest.
