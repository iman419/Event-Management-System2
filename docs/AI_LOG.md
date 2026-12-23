
# AI Log

## Milestone 1

### Tools and Tasks

- **Tool:** ChatGPT.
- **Tasks:** Project planning, repository setup, preparation of AI documentation, static frontend development, SPA navigation, responsive design checks, and ERD planning.
- **What was done:** Prepared `AGENTS.md`, three custom agent instruction files, the `update-ai-log` skill, the initial project structure, the static EventHub frontend, and the draft ERD.
- **Review:** The frontend was opened locally through XAMPP. SPA navigation, the mobile menu, the Login and Register views, the Administration view, and the event preview form were manually checked.

### Case 1: Incorrect AI Log File Location

- **What went wrong:** The AI initially guided the setup in a way that left `AI_LOG.md` in the project root instead of the required `docs/AI_LOG.md` location.
- **How the problem was noticed:** The project requirements and folder structure were checked against the required documentation location.
- **How it was corrected:** The file was moved to `docs/AI_LOG.md`, and the change was committed and pushed to the `milestone1` branch.

### Case 2: Incorrect Guidance About Creating the Skill

- **What went wrong:** The AI initially gave confusing guidance about where to create the `update-ai-log` skill, leading to uncertainty about its required location.
- **How the problem was noticed:** The folder structure was reviewed against the intended skill path.
- **How it was corrected:** The skill was placed at `.agents/skills/update-ai-log/SKILL.md`.

### Outstanding Checks

- Verify that all required folders and documentation files are tracked by Git.
- Verify the complete README content against the M1 requirements.
- Review the final Git status and push any remaining changes.
- Confirm the ERD renders correctly on GitHub.


## Milestone 2

### Tools and Tasks

- **Tool:** ChatGPT and XAMPP (PHP CLI, MySQL, phpMyAdmin).
- **Tasks:** MySQL schema creation, database configuration, reusable Base DAO implementation, and DAO classes for users, categories, venues, events, registrations, and reviews.
- **What was done:** Added `database/event_management.sql` with six relational tables, primary and foreign keys, and sample records. Added `backend/config/Database.php`, `backend/config/config.example.php`, `backend/dao/BaseDao.php`, and six entity-specific DAO classes.
- **Configuration and security:** Created a local `backend/config/config.php` for database credentials. It is excluded from Git; only `config.example.php` is intended to be committed.
- **Verification:** Imported the SQL file through phpMyAdmin and confirmed that the database contains six tables and sample users. Verified the PDO MySQL connection, tested `UserDao` read operations, and tested create, update, and delete operations on a temporary user record. The temporary test user was deleted successfully. PHP syntax checks passed for all seven DAO PHP files.

### AI Assistance and Review

- ChatGPT assisted with preparing the SQL schema, database configuration, reusable DAO methods, and entity-specific DAO classes.
- The generated code was checked using PHP syntax checks and local MySQL tests. The database connection and `UserDao` operations were tested in XAMPP.

### Outstanding Checks

- Review the DAO implementation and SQL schema against all Milestone 2 requirements.
- Verify that the README and `AGENTS.md` accurately describe the current project.
- Check the final staged changes and confirm that local credentials are not included.
- Commit and push the Milestone 2 changes on the `milestone2` branch, then open a pull request.


## Milestone 3

### Tools and Tasks

- **Tool:** ChatGPT.
- **Tasks:** Services, FlightPHP CRUD routes, OpenAPI documentation and the external API endpoint.
- **Important prompts:** The exact prompts were not saved.
- **What was done:** Services for all six entities, CRUD routes, OpenAPI documentation with Swagger UI, and `HolidayService` with the endpoint `GET /holidays/{year}` that calls the Nager.Date API.

Both cases below are mistakes in the CRUD code. They were found and fixed during the Milestone 4 review, which was done with Claude.

### Case 1: Update Returned 404 for an Existing Record

- **What went wrong:** The routes returned "not found" when the update method returned `false`. MySQL `rowCount()` counts only changed rows, so saving a record without changing any value returned 404 even though the record exists.
- **How the problem was noticed:** `PUT /categories/1` was sent with the same name that was already in the database. The response was 404 "Category not found".
- **How it was corrected:** The option `PDO::MYSQL_ATTR_FOUND_ROWS` was added in `Database.php`, so `rowCount()` returns found rows.

### Case 2: Delete and Create Returned 500 Instead of a Clear Message

- **What went wrong:** The CRUD code did not handle database constraints. Deleting a category that is used by events and creating a category with an existing name caused a `PDOException` and a 500 response.
- **How the problem was noticed:** `DELETE /categories/1` and `POST /categories/` with the name "Education" were tested, and both returned 500.
- **How it was corrected:** The services check for a constraint violation (`BaseDao::isConstraintViolation()`) and return 400 with a message for the user.


## Milestone 4

### Tools and Tasks

- **Tools:** ChatGPT and Claude.
- **Tasks (ChatGPT):** First version of Milestone 4: JWT login and registration, middleware, admin pages and the reviews page. The exact prompts were not saved.
- **Tasks (Claude):** Review of the existing Milestone 1-4 code against the project requirements, bug fixes, completion of Milestone 4, testing and documentation.
- **Most important prompt for Claude (translated from Bosnian):** "This is my web project, Event Management System. Milestones 1, 2 and 3 are done and part of Milestone 4. Do everything that is needed for Milestone 4 and, if needed, fix what is already done. I also sent the project requirements."
- **Backend changes:** Request logging for all responses, central JSON error handling, reusable role and owner checks, `GET /auth/me`, clear 400 messages for duplicates and records in use, external API logging, `.env.example`, blocked browser access to `.env` and the logs.
- **Frontend changes:** Shared `js/api.js`, all static content replaced with API data, pages for managing users and registrations, Holidays page, event details, dashboard and profile with real data, admin menu, redirect to login on 401.
- **Documentation:** OpenAPI with request bodies and JWT authorization, README, AGENTS.md, ERD.
- **Verification by the AI:** API requests for all entities as guest, user and admin, and an automated browser test on Apache, PHP 8.3 and MariaDB. The external API was first tested with a local replacement server and then with the real Nager.Date API on the local XAMPP installation.

The three cases below are mistakes in the first version generated by ChatGPT. They were found and fixed with Claude.

### Case 1: Rejected Requests Were Missing from the Info Log

- **What went wrong:** Request logging was in the `after()` method of a route middleware. When `AuthMiddleware` or `RoleMiddleware` stopped a request with `Flight::jsonHalt()`, the script ended and `after()` was never called, so requests with status 401 and 403 were not in `info.log`. Unknown addresses (404) and exceptions (500) were missing too.
- **How the problem was noticed:** Requests without a token and with a regular user's token were sent to admin endpoints and compared with the content of `info.log`.
- **How it was corrected:** Logging was connected to the Flight event `flight.response.sent`, which is triggered for every response.

### Case 2: Wrong Password Was Shown as an Expired Session

- **What went wrong:** The frontend treated every 401 response as an expired session. After a wrong password, the user was logged out and the login page was loaded again, instead of showing "Invalid email or password."
- **How the problem was noticed:** By reading `apiRequest()` in `app.js` and checking which endpoints can return 401.
- **How it was corrected:** `Api.request()` in `js/api.js` does not apply the expired session rule to `/auth/login`. A browser test confirmed the correct message.

### Case 3: Stack Trace Was Visible When the Database Was Down

- **What went wrong:** Services are created while the route files are loaded, before `Flight::start()`. A database connection error at that point was not handled by Flight, so the response contained the PHP stack trace and file paths.
- **How the problem was noticed:** The database port was changed to a wrong value and `GET /events` was called.
- **How it was corrected:** `ErrorHandler::register()` is called at the beginning of `index.php` and also sets the PHP exception handler. The client now receives a JSON message and the details are in `error.log`.


## Milestone 5

### Tools and Tasks

- **Tool:** Claude.
- **Most important prompt (translated from Bosnian):** "Let's do Milestone 5. Do everything in VS Code that is needed for Milestone 5." The Milestone 5 requirements were sent together with the prompt.
- **Frontend MVC:** New `frontend/services/` folder. `api-service.js` is the only file that sends requests to the backend. `crud-service.js` creates the shared CRUD methods, and one service file exists for each entity (auth, events, categories, venues, reviews, users, registrations, holidays). Page scripts call these services and no longer call `fetch` directly. Helper functions moved from `js/api.js` to `js/utils.js`, and `js/api.js` was removed.
- **Validation:** Backend: shared `backend/services/Validator.php` (required text, maximum length, email, password length, rating 1-5, date format, new events only in the future), used by the user, category, venue, event and review services. Invalid data returns 400 with a message. Frontend: HTML attributes (`required`, `maxlength`, `minlength`, `type="email"`, `min` for the event date) with the same limits as the backend, and a check in `js/utils.js` that rejects fields that contain only spaces before a request is sent.
- **Deployment:** InfinityFree hosting with a MySQL database, files uploaded with FileZilla, database credentials set in `config.php` on the server. Live link and test accounts added to the README.
- **Verification by the AI:** Automated browser test of all pages on Apache, PHP 8.3 and MariaDB (59 checks), API requests with invalid data for each validation rule, and a browser test that invalid forms do not send a request. On the hosted site: database endpoints, `GET /holidays/2027` (external API), 401 without a token, and blocked `config.php`, `.env`, `database/` and `vendor/`. Login on the hosted site was tested by the student.

### Case 1: Wrong Address Because of a Period

- **What went wrong:** The AI wrote the hosting control panel address at the end of a sentence, followed by a period. The address was copied together with the period (`dash.infinityfree.com.`) and the browser showed a 404 error.
- **How the problem was noticed:** The screenshot of the error showed the period at the end of the address.
- **How it was corrected:** The AI gave the full address on a separate line, without punctuation.

### Case 2: SQL Script Could Not Be Imported on the Hosting

- **What went wrong:** `database/event_management.sql` starts with `CREATE DATABASE` and `USE event_management_system`. Free hosting does not allow creating a database from SQL, and the database has a different name (`if0_..._eventhub`), so importing the whole file would fail.
- **How the problem was noticed:** The AI checked the SQL file for these statements before the import.
- **How it was corrected:** Only the part after these lines was run in phpMyAdmin. The README explains this step.

### Case 3: Private Folders Were Reachable on the Hosting

- **What went wrong:** The root `.htaccess` from Milestone 4 blocked only `.env` and `.git`. On the hosting, where the project folder is the website root, `database/event_management.sql` (with password hashes) and `vendor/` could be opened in the browser.
- **How the problem was noticed:** The AI reviewed which folders would be uploaded and which `.htaccess` rules protect them.
- **How it was corrected:** The root `.htaccess` now also returns 404 for `vendor/`, `database/` and `docs/`, and opens the application from the main address. This was tested on a local Apache server and then on the hosted site.
