<?php

declare(strict_types=1);

/**
 * Request logging and the only place that writes to the log files.
 *
 * backend/logs/info.log  - every request, successful logins/registrations, external API calls
 * backend/logs/error.log - exceptions, database errors, failed logins, 401/403, external API failures
 */
class LoggingMiddleware
{
    private static float $startTime = 0.0;
    private static bool $requestLogged = false;

    /**
     * Register request logging once for the whole application.
     *
     * A normal "after" middleware is skipped when AuthMiddleware or RoleMiddleware
     * stops the request, so 401 and 403 would be missing from the info log.
     * Flight triggers "flight.response.sent" for every response, so nothing is missed.
     */
    public static function register(): void
    {
        self::$startTime = microtime(true);

        Flight::onEvent('flight.response.sent', [self::class, 'logRequest']);
    }

    /**
     * Example: [2026-12-01 14:05:12] INFO GET /events 200 user=2 role=user 35ms
     */
    public static function logRequest(\flight\net\Response $response): void
    {
        // Flight::jsonHalt() sends the response twice, but one request is one log line.
        if (self::$requestLogged) {
            return;
        }

        self::$requestLogged = true;

        $duration = (int)round((microtime(true) - self::$startTime) * 1000);

        self::log(sprintf(
            '%s %d %s %dms',
            self::requestName(),
            $response->status(),
            self::userInfo(),
            $duration
        ));
    }

    public static function log(string $message): void
    {
        self::write('info.log', 'INFO', $message);
    }

    /**
     * The request and the user are added to every error automatically.
     * Example: [2026-12-01 14:05:13] ERROR POST /events user=2 role=user 403 Admin role required
     */
    public static function error(string $message): void
    {
        self::write(
            'error.log',
            'ERROR',
            self::requestName() . ' ' . self::userInfo() . ' ' . $message
        );
    }

    private static function requestName(): string
    {
        $request = Flight::request();

        // Log only the path, without query parameters.
        return $request->method . ' ' . strtok($request->url, '?');
    }

    private static function userInfo(): string
    {
        // AuthMiddleware stores the user after it verifies the token.
        $user = Flight::get('user');

        return sprintf('user=%s role=%s', $user['user_id'] ?? 'guest', $user['role'] ?? 'guest');
    }

    private static function write(string $file, string $level, string $message): void
    {
        $directory = __DIR__ . '/../logs';

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        // Remove line breaks so that user input cannot create fake log lines.
        $message = str_replace(["\r", "\n"], ' ', $message);

        file_put_contents(
            $directory . '/' . $file,
            sprintf("[%s] %s %s\n", date('Y-m-d H:i:s'), $level, $message),
            FILE_APPEND | LOCK_EX
        );
    }
}
