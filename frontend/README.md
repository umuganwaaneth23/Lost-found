# Frontend

The current frontend is the interactive Swagger UI for the Express API.
`public/swagger.html` provides its styled entry page and `public/openapi.json`
defines the API operations and request examples.

The frontend is served by the backend at `/documentation/swagger.html`. The
Swagger UI bundle and stylesheet are loaded from the Swagger UI CDN.
