<?php

declare(strict_types=1);

require_once __DIR__ . '/LoggingMiddleware.php';

/**
 * Central error handling. Every exception that is not caught in a route ends here.
 * Details go to error.log, the client receives only a safe JSON message.
 */
class ErrorHandler
{
    public static function register(): void
    {
        // Exceptions thrown while Flight is handling a request.
        Flight::map('error', [self::class, 'handle']);

        // Exceptions thrown earlier, for example when the database is not running.
        set_exception_handler([self::class, 'handle']);

        // Flight returns HTML for these two cases by default.
        Flight::map('notFound', function (): void {
            Flight::jsonHalt(['error' => 'Endpoint not found.'], 404);
        });

        Flight::map('methodNotFound', function (): void {
            Flight::jsonHalt(['error' => 'Method not allowed.'], 405);
        });
    }

    public static function handle(Throwable $exception): void
    {
        // Services throw InvalidArgumentException when the input is not valid.
        if ($exception instanceof InvalidArgumentException) {
            Flight::jsonHalt(['error' => $exception->getMessage()], 400);
        }

        LoggingMiddleware::error(sprintf(
            '500 %s: %s (%s:%d)',
            get_class($exception),
            $exception->getMessage(),
            basename($exception->getFile()),
            $exception->getLine()
        ));

        Flight::jsonHalt(['error' => 'Internal server error. Please try again later.'], 500);
    }
}
