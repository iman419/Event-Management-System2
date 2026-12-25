# AGENTS.md

## Project
Event Management System is a web application for discovering events and managing event registrations.
Roles: admin, user.
Entities: users, events, categories, venues, registrations, reviews.

## Technology Stack
- Frontend: HTML, CSS, JavaScript, Bootstrap 5, single-page application (SPA).
- Backend: PHP with FlightPHP REST API.
- Database: MySQL accessed through PHP PDO.
- API documentation: OpenAPI and Swagger (backend/docs/openapi.yaml).
- Authentication: JWT (firebase/php-jwt), secret in .env (vlucas/phpdotenv).
- External API: Nager.Date public holidays, no API key.
- Local development: XAMPP.
- Hosting: InfinityFree (https://eventhub-iman.infinityfree.io), files uploaded with FTP.

## Folder Structure
- frontend/: css/, js/, services/, views/, assets/
- backend/: routes/, services/, dao/, middleware/, config/, logs/, docs/
- database/: event_management.sql with the schema and sample data.
- docs/: AI_LOG.md and project documentation.

## Frontend Rules
- Keep frontend code separate from backend code.
- Use HTML, CSS, JavaScript and Bootstrap 5.
- Make the application responsive and mobile-friendly.
- Each view should be organized in frontend/views/.
- Frontend MVC: views/ are the HTML views, js/ contains the page scripts (controllers), services/ contains the only code that talks to the backend.
- services/api-service.js contains the login session and Api.request(). It is the only file that calls fetch() for the API, because it sends the JWT token and handles 401.
- Each entity has a service file in services/ (event-service.js, category-service.js, ...). Simple entities use createCrudService() from crud-service.js. Page scripts call these services and never call Api.request() or fetch() for the API directly.
- js/utils.js contains shared helpers (escapeHTML, formatDate, showMessage) and the global form check for fields that contain only spaces.
- Every form field has HTML validation attributes (required, maxlength, minlength, type, min) with the same limits as the backend.
- js/app.js contains navigation and shared pages. Larger pages have their own script, which starts on the "viewLoaded" event.
- Do not add static or sample data to the views. All data comes from the API.
- Use escapeHTML() for every value from the API that is inserted into HTML.
- Hide admin features from regular users, but never rely on that for security. The backend must check the role.

## Backend Rules
- Use FlightPHP for REST API routes.
- Follow the route -> service -> DAO -> database architecture.
- Only service classes may call DAO classes.
- Use PHP PDO prepared statements for database queries.
- Return JSON responses with appropriate HTTP status codes.
- Protected routes use [AuthMiddleware::class], admin routes use [AuthMiddleware::class, new RoleMiddleware('admin')].
- Use RoleMiddleware::requireOwnerOrAdmin() when a user may change only their own record.
- LoggingMiddleware::register() and ErrorHandler::register() are called once in index.php. Do not add logging to every route.
- Validate input in services with backend/services/Validator.php (text, optionalText, email, password, integerInRange, dateTime). Keep the limits equal to the database columns and the frontend maxlength values.
- Services throw InvalidArgumentException for invalid input. ErrorHandler returns it as 400, and all other exceptions as 500.
- Write to the logs only with LoggingMiddleware::log() and LoggingMiddleware::error().
- Update backend/docs/openapi.yaml when an endpoint changes.

## Naming Conventions
- PHP classes: PascalCase, one class per file (EventService.php).
- PHP and JavaScript methods and variables: camelCase.
- Route files and API paths: lowercase plural (events.php, /events).
- Views and frontend scripts: kebab-case (admin-users.html, admin-users.js).

## Database Rules
- Use MySQL with primary keys and foreign keys.
- Use snake_case for database tables and columns.
- Implement CRUD operations for at least five entities.
- Do not change the database schema without discussing the change first.

## Security Rules
- Hash passwords securely.
- Use JWT for authentication and authorization.
- Store credentials, JWT secrets and API keys in configuration files excluded from Git.
- Commit config.example.php and .env.example instead of files containing real secrets.
- Never expose stack traces, SQL queries or secrets in API responses.
- The root .htaccess blocks .env, .git, vendor/, database/ and docs/. The backend .htaccess blocks config/, logs/ and the PHP source folders. Keep these rules when adding folders.

## AI Assistant Rules
- Explain changes in simple language.
- Work in small steps and list changed files.
- Do not add libraries or frameworks without approval.
- Do not modify unrelated files.
- Do not invent project requirements or AI log entries.
- Ensure the student understands the code before accepting it.
