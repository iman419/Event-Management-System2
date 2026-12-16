# Event Management System

## Project Description

Event Management System (EventHub) is a single-page web application for discovering events and managing event registrations. Visitors can browse events, categories and public holidays. Registered users can sign up for events and write reviews. Administrators manage all data in the system.

## User Roles

| Feature | Guest | User | Admin |
|---|---|---|---|
| Browse events, categories, venues, reviews and holidays | Yes | Yes | Yes |
| Register for an event, cancel own registration | No | Yes | Yes |
| Create, edit and delete own reviews | No | Yes | Yes |
| Dashboard and profile | No | Yes | Yes |
| Manage events, categories, venues, users, all registrations and all reviews | No | No | Yes |

### Test Accounts

The sample data contains one account for each role. They are for local testing only.

| Role | Email | Password |
|---|---|---|
| Admin | admin@example.com | SamplePassword123! |
| User | user@example.com | SamplePassword123! |

## Entities and Relationships

- **Users** make registrations and write reviews. Admins create events.
- **Categories** classify events. Each event has one category.
- **Venues** host events. Each event has one venue.
- **Events** receive registrations and reviews.
- **Registrations** connect users and events. A user can have one registration per event.
- **Reviews** connect users and events. A user can write one review per event.

See [docs/ERD.md](docs/ERD.md) for the entity-relationship diagram.

## Technology Stack

- **Frontend:** HTML, CSS, JavaScript, Bootstrap 5 (single-page application, AJAX with `fetch`)
- **Backend:** PHP and FlightPHP REST API
- **Database:** MySQL, accessed through PHP PDO and DAO classes
- **Authentication:** JWT (`firebase/php-jwt`)
- **API Documentation:** OpenAPI and Swagger UI
- **Local Development:** XAMPP

## External API

The application uses [Nager.Date](https://date.nager.at), a free public holidays API that does not need a key. The backend calls it in `HolidayService` and provides the result at `GET /holidays/{year}`.

- The **Holidays** page lists public holidays in Bosnia and Herzegovina and the events planned on those days.
- The **Event Details** page shows a notice when the event is on a public holiday.

The call has a timeout of 5 seconds. If the API is unavailable, the failure is written to the error log, the user sees a clear message and the rest of the application keeps working.

## Running the Project Locally

1. Clone the project into the XAMPP `htdocs` folder, so that the path is `htdocs/Event-Management-System2`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open [phpMyAdmin](http://localhost/phpmyadmin) and import `database/event_management.sql`. The import deletes existing tables of this project and creates them again with sample data.
4. Copy `backend/config/config.example.php` to `backend/config/config.php` and set the database credentials.
5. Copy `.env.example` to `.env` and set `JWT_SECRET` (at least 64 characters). Generate one with:

   `php -r "echo bin2hex(random_bytes(32));"`

6. Run `composer install` in the project folder.
7. Open the application:

   [http://localhost/Event-Management-System2/frontend/views/index.html](http://localhost/Event-Management-System2/frontend/views/index.html)

`config.php`, `.env`, the log files and `vendor/` are not committed to Git.

## API Documentation

Swagger UI: [http://localhost/Event-Management-System2/backend/docs/swagger.html](http://localhost/Event-Management-System2/backend/docs/swagger.html)

To test protected endpoints, call `POST /auth/login`, copy the token and paste it into the **Authorize** window.

## Middleware and Logging

| Class | Purpose |
|---|---|
| `AuthMiddleware` | Verifies the JWT token, returns 401 |
| `RoleMiddleware` | Checks the role or the owner of a record, returns 403 |
| `LoggingMiddleware` | Writes every request to the info log |
| `ErrorHandler` | Catches exceptions, logs them and returns a safe JSON message |

- `backend/logs/info.log`: all requests, successful logins and registrations, external API calls
- `backend/logs/error.log`: exceptions, database errors, failed logins, rejected requests (401/403), external API failures

```
[2026-12-16 13:17:00] INFO PUT /venues/4 200 user=1 role=admin 3ms
[2026-12-16 13:17:00] ERROR POST /events/ user=2 role=user 403 Access denied. Required role: admin.
```

## Project Structure

- `frontend/`: `views/` (HTML pages), `js/` (application scripts), `css/`
- `backend/`: `routes/`, `services/`, `dao/`, `middleware/`, `config/`, `logs/`, `docs/` (OpenAPI and Swagger)
- `database/`: SQL schema and sample data
- `docs/`: ERD and AI usage log
- `.github/agents/`, `.agents/skills/`: instructions for AI assistants

## Deployment

The application is not deployed yet. The live link will be added in Milestone 5.
