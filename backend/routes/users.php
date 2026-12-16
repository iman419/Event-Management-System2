<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

$userService = new UserService();

// All user management routes require authentication and admin privileges.
Flight::group('/users', function () use ($userService) {

    Flight::route('GET /', function () use ($userService) {
        Flight::json($userService->getAllUsers(), 200);
    });

    Flight::route('GET /@id', function ($id) use ($userService) {
        $user = $userService->getUserById((int)$id);

        if (!$user) {
            Flight::json(['error' => 'User not found'], 404);
            return;
        }

        Flight::json($user, 200);
    });

    Flight::route('POST /', function () use ($userService) {
        try {
            $data = Flight::request()->data->getData();
            $id = $userService->createUser($data, $data['role'] ?? 'user');

            Flight::json(['message' => 'User created', 'id' => $id], 201);
        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('PUT /@id', function ($id) use ($userService) {
        try {
            $data = Flight::request()->data->getData();
            $currentUser = Flight::get('user');
            $updated = $userService->updateUser((int)$id, $data, $currentUser['user_id']);

            if (!$updated) {
                Flight::json(['error' => 'User not found'], 404);
                return;
            }

            Flight::json(['message' => 'User updated'], 200);
        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('DELETE /@id', function ($id) use ($userService) {
        $currentUser = Flight::get('user');
        $deleted = $userService->deleteUser((int)$id, $currentUser['user_id']);

        if (!$deleted) {
            Flight::json(['error' => 'User not found'], 404);
            return;
        }

        Flight::json(['message' => 'User deleted'], 200);
    });

}, [AuthMiddleware::class, new RoleMiddleware('admin')]);
