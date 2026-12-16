<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthService
{
    private string $secretKey;
    private int $tokenExpiration = 3600;

    public function __construct()
    {
        // Read the JWT secret from the .env configuration.
        $secret = $_ENV['JWT_SECRET'] ?? '';

        if (strlen($secret) < 64) {
            throw new RuntimeException('JWT secret is missing or invalid.');
        }

        $this->secretKey = $secret;
    }

    /**
     * Generate a JWT token for an authenticated user.
     */
    public function generateToken(array $user): string
    {
        $issuedAt = time();
        $expiration = $issuedAt + $this->tokenExpiration;

        // Define the information stored inside the JWT payload.
        $payload = [
            'iat' => $issuedAt,
            'exp' => $expiration,
            'sub' => (string)$user['user_id'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        // Sign the token using the HS256 algorithm.
        return JWT::encode($payload, $this->secretKey, 'HS256');
    }

    /**
     * Verify a JWT token and return its decoded payload.
     */
    public function validateToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode(
                $token,
                new Key($this->secretKey, 'HS256')
            );

            return [
                'user_id' => (int)$decoded->sub,
                'email' => $decoded->email,
                'role' => $decoded->role
            ];

        } catch (Throwable $exception) {
            // Invalid, expired or incorrectly signed tokens are rejected.
            return null;
        }
    }
}
