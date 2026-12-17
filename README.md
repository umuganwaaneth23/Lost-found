# ClaimBack

ClaimBack is a backend-only PHP/MySQL REST API for lost document and property recovery.

## Local setup

1. Copy `.env.example` to `.env`.
2. Import `database/lost_found_db.sql` in phpMyAdmin or MySQL.
3. Create the initial administrator with:
   `php backend/setup_admin.php`
4. Start XAMPP Apache.

API base:
`http://localhost/Lost-found/backend/api.php`

Health check:
`http://localhost/Lost-found/backend/api.php/health`

Swagger UI:
`http://localhost/Lost-found/documentation/swagger.html`

For Swagger authorization, use **Authorize** and paste the access token itself. The UI adds `Bearer`; the API also tolerates a duplicated prefix.

Default setup administrator:
- Email: `admin@claimback.local`
- Password: `AdminPass123`

Set `ADMIN_EMAIL`, `ADMIN_PHONE`, and `ADMIN_PASSWORD` environment variables before setup to override these defaults.

Never commit `.env` or production secrets.

## Backend-only deliverables
- `backend/`: API implementation and setup utilities
- `database/lost_found_db.sql`: schema and constraints
- `documentation/openapi.json`: Swagger/OpenAPI specification
- `documentation/api_documentation.md`: endpoint reference
- `tests/ClaimBack_Postman_Collection.json`: Postman test collection
- `tests/api_smoke_test.ps1`: local health and administrator smoke test
