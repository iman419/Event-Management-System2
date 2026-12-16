<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/LoggingMiddleware.php';

class AuthMiddleware
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function before(array $params): bool
    {
        $authorization = null;

        // Method 1: Read Authorization through Flight.
        $authorization = Flight::request()->getHeader('Authorization');

        // Method 2: Read directly from PHP server variables.
        if (!$authorization) {
            $authorization = $_SERVER['HTTP_AUTHORIZATION']
                ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
                ?? null;
        }

        // Method 3: Read from request headers.
        if (!$authorization && function_exists('getallheaders')) {
            $headers = getallheaders();

            foreach ($headers as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    $authorization = $value;
                    break;
                }
            }
        }

        if (
            !$authorization ||
            !preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $matches)
        ) {
            LoggingMiddleware::error('401 Missing authentication token.');

            Flight::jsonHalt([
                'error' => 'Authentication required.'
            ], 401);

            return false;
        }

        $token = trim($matches[1]);

        $user = $this->authService->validateToken($token);

        if ($user === null) {
            LoggingMiddleware::error('401 Invalid or expired token.');

            Flight::jsonHalt([
                'error' => 'Invalid or expired token.'
            ], 401);

            return false;
        }

        Flight::set('user', $user);

        return true;
    }
}
