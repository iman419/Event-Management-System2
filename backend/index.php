<?php

declare(strict_types=1);

// Serve static files directly.
if (php_sapi_name() === 'cli-server') {
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = __DIR__ . $uri;

    if ($uri !== '/' && is_file($file)) {
        return false;
    }
}

// Load dependencies.
require_once __DIR__ . '/../vendor/autoload.php';

// Register logging and error handling first, so that errors
// during startup (missing configuration, database down) are covered too.
require_once __DIR__ . '/middleware/LoggingMiddleware.php';
require_once __DIR__ . '/middleware/ErrorHandler.php';

LoggingMiddleware::register();
ErrorHandler::register();

// Used for log times and for checking whether an event has already started.
date_default_timezone_set('Europe/Sarajevo');

// Load secrets from .env (JWT_SECRET).
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

require_once __DIR__ . '/config/Database.php';

// Load routes.
require_once __DIR__ . '/routes/auth.php';
require_once __DIR__ . '/routes/users.php';
require_once __DIR__ . '/routes/categories.php';
require_once __DIR__ . '/routes/venues.php';
require_once __DIR__ . '/routes/events.php';
require_once __DIR__ . '/routes/registrations.php';
require_once __DIR__ . '/routes/reviews.php';
require_once __DIR__ . '/routes/holidays.php';

Flight::set('flight.base_url', '');

// Start application.
Flight::start();
