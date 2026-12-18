# Project structure

## Project type

Backend-only PHP/MySQL REST API. The repository has no browser application
source; the Swagger page is API documentation.

## Top-level areas

- `backend/`: HTTP API entry point and dispatcher, authentication/response
  helpers, database/environment configuration, administrator/database setup
  scripts, test-data cleanup, and uploaded-image directory.
- `database/`: MySQL schema and initialization SQL.
- `documentation/`: API/OpenAPI documentation, Swagger UI, proposal,
  requirements, data design, and system design.
- `tests/`: Postman collection and PowerShell API smoke test.
- Root: service metadata endpoint, Docker deployment files, environment
  templates, and project/deployment documentation.

The current inventory contains 9 PHP files, 7 Markdown files, 2 JSON files,
and 1 PowerShell test script. There is no `composer.json`, frontend build
manifest, or application package manifest.

## Runtime layers and entry points

- HTTP: root `index.php` reports API URLs; `backend/api.php` loads the
  `backend/index.php` REST dispatcher. The dispatcher handles health,
  authentication, administrator, finder, normal-user, notification, and
  image-upload operations.
- Shared API support: `backend/helpers.php` handles JSON responses, request
  parsing, custom bearer-token authentication, role checks, validation,
  activity logging, and notifications.
- Persistence/configuration: `backend/config/database.php` creates a PDO
  MySQL connection; `backend/config/environment.php` reads `.env` and process
  environment variables.
- CLI: `backend/setup_database.php`, `backend/setup_admin.php`, and
  `backend/cleanup_test_data.php`.
- Static documentation: `documentation/swagger.html` loads
  `documentation/openapi.json`.

## Functional areas

- Health and service metadata
- Registration, login, profile, and bearer-token authorization
- Administrator account, item, match, report, and activity management
- Finder lost-item reporting and match response
- Normal-user found-item reporting
- Similarity-based lost/found matching and notifications
- Image upload and static image retrieval
- MySQL initialization and administrator bootstrap
