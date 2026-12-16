<?php

declare(strict_types=1);

require_once __DIR__ . '/LoggingMiddleware.php';

/**
 * Reusable role check. It must run after AuthMiddleware, which sets the user.
 *
 * Usage: [AuthMiddleware::class, new RoleMiddleware('admin')]
 */
class RoleMiddleware
{
    private string $requiredRole;

    public function __construct(string $requiredRole)
    {
        $this->requiredRole = $requiredRole;
    }

    public function before(array $params): bool
    {
        $user = Flight::get('user');

        if (($user['role'] ?? null) !== $this->requiredRole) {
            self::deny('Access denied. Required role: ' . $this->requiredRole . '.');
        }

        return true;
    }

    /**
     * Allow access only to the owner of a record or to an admin.
     * Used for registrations and reviews, where the role alone is not enough.
     */
    public static function requireOwnerOrAdmin(int $ownerId): void
    {
        $user = Flight::get('user');

        if ($user['role'] !== 'admin' && (int)$user['user_id'] !== $ownerId) {
            self::deny('Access denied. This record belongs to another user.');
        }
    }

    /**
     * Log the rejected request and stop with 403.
     */
    public static function deny(string $message): void
    {
        LoggingMiddleware::error('403 ' . $message);

        Flight::jsonHalt(['error' => $message], 403);
    }
}
