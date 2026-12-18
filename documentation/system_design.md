# Backend system design

## Architecture
The API is a Node.js/Express service. `src/server.js` loads environment
configuration and starts the HTTP server; `src/app.js` defines the legacy
`/backend/api.php` routes and middleware. MySQL access uses
`mysql2`, while matching, validation, and token/password helpers are kept in
separate modules. Docker Compose runs the API and MySQL with persistent storage
for database data and uploaded images.

## Security
- Passwords use bcrypt hashes and retain compatibility with existing `$2y$`
  hashes in the migrated account store.
- Protected endpoints require signed bearer tokens.
- Account status is checked for every protected request.
- Administrative and role routes require both role and active-status checks.
- SQL statements use parameterized MySQL queries.
- Configuration and database passwords come from environment variables.
- Security headers restrict MIME sniffing and framing.
- Image uploads are type and size checked and stored with generated names.
- Production startup requires an application signing secret.

## Matching
The matching engine compares item name, category, description, location, and date proximity. A weighted score of at least 60 creates a possible match. This is a suggestion only; the Finder must confirm or reject it.
