# Backend system design

## Architecture
The API uses a route-dispatch PHP entry point, configuration modules, helpers, PDO database access, role-based authorization, and service logic for matching and notifications.

## Security
- Passwords use `password_hash()` and `password_verify()`.
- Protected endpoints require signed bearer tokens.
- Account status is checked for every protected request.
- Administrative and role routes require both role and active-status checks.
- SQL statements use PDO prepared statements.
- Configuration and database passwords come from environment variables.
- Security headers restrict MIME sniffing and framing.
- Image uploads are type and size checked and stored with generated names.

## Matching
The matching engine compares item name, category, description, location, and date proximity. A weighted score of at least 60 creates a possible match. This is a suggestion only; the Finder must confirm or reject it.
