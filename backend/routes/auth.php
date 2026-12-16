<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../middleware/LoggingMiddleware.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

$userService = new UserService();
$authService = new AuthService();

/**
 * Register a new regular user and generate a JWT.
 */
Flight::route('POST /auth/register', function () use ($userService, $authService) {
    try {
        $data = Flight::request()->data->getData();

        $userId = $userService->createUser($data);
        $user = $userService->getUserById($userId);

        if ($user === null) {
            LoggingMiddleware::error('500 Registration failed: user could not be retrieved.');

            Flight::json([
                'error' => 'User registration failed.'
            ], 500);
            return;
        }

        $token = $authService->generateToken($user);

        LoggingMiddleware::log(
            'Successful registration. User ID: ' . $userId
        );

        Flight::json([
            'message' => 'Registration successful.',
            'token' => $token,
            'user' => $user
        ], 201);

    } catch (InvalidArgumentException $e) {
        LoggingMiddleware::error(
            '400 Registration failed: ' . $e->getMessage()
        );

        Flight::json([
            'error' => $e->getMessage()
        ], 400);
    }
});

/**
 * Authenticate a user and generate a JWT.
 */
Flight::route('POST /auth/login', function () use ($userService, $authService) {
    $data = Flight::request()->data->getData();

    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if ($email === '' || $password === '') {
        Flight::json(['error' => 'Email and password are required.'], 400);
        return;
    }

    $user = $userService->authenticateUser($email, $password);

    if ($user === null) {
        LoggingMiddleware::error('401 Failed login for email: ' . $email);

        Flight::json(['error' => 'Invalid email or password.'], 401);
        return;
    }

    $token = $authService->generateToken($user);

    LoggingMiddleware::log('Successful login. User ID: ' . $user['user_id']);

    Flight::json([
        'message' => 'Login successful.',
        'token' => $token,
        'user' => $user
    ], 200);
});

/**
 * Return the account of the logged-in user (profile page).
 */
Flight::route('GET /auth/me', function () use ($userService) {
    $user = $userService->getUserById(Flight::get('user')['user_id']);

    if ($user === null) {
        Flight::json(['error' => 'User not found'], 404);
        return;
    }

    Flight::json($user, 200);
})->addMiddleware(AuthMiddleware::class);
