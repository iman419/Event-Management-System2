<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/RegistrationService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

$registrationService = new RegistrationService();

// All registration routes require authentication.
Flight::group('/registrations', function () use ($registrationService) {

    // Users can see only their own registrations.
    // Admins can see all registrations.
    Flight::route('GET /', function () use ($registrationService) {
        $user = Flight::get('user');
        $registrations = $registrationService->getAllRegistrations();

        if ($user['role'] !== 'admin') {
            $registrations = array_filter(
                $registrations,
                fn($registration) =>
                    (int)$registration['user_id'] === (int)$user['user_id']
            );
        }

        Flight::json(array_values($registrations), 200);
    });

    // Users can view only their own registration.
    // Admins can view any registration.
    Flight::route('GET /@id', function ($id) use ($registrationService) {
        try {
            $registration = $registrationService->getRegistrationById((int)$id);

            if (!$registration) {
                Flight::json(['error' => 'Registration not found'], 404);
                return;
            }

            RoleMiddleware::requireOwnerOrAdmin((int)$registration['user_id']);

            Flight::json($registration, 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    // Users can register only themselves for an event.
    // Admins can also register another user by sending user_id.
    Flight::route('POST /', function () use ($registrationService) {
        try {
            $data = Flight::request()->data->getData();
            $user = Flight::get('user');

            if ($user['role'] === 'admin' && isset($data['user_id'])) {
                $id = $registrationService->createRegistration($data);
            } else {
                $id = $registrationService->registerUserForEvent(
                    (int)$user['user_id'],
                    (int)($data['event_id'] ?? 0)
                );
            }

            Flight::json([
                'message' => 'Registration created',
                'id' => $id
            ], 201);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    // Users can cancel their own registration.
    // Admins can update registration details.
    Flight::route('PUT /@id', function ($id) use ($registrationService) {
        try {
            $registration = $registrationService->getRegistrationById((int)$id);

            if (!$registration) {
                Flight::json(['error' => 'Registration not found'], 404);
                return;
            }

            $user = Flight::get('user');
            $data = Flight::request()->data->getData();

            if ($user['role'] === 'admin') {
                $updated = $registrationService->updateRegistration(
                    (int)$id,
                    $data
                );
            } else {
                RoleMiddleware::requireOwnerOrAdmin((int)$registration['user_id']);

                if (($data['status'] ?? null) !== 'cancelled') {
                    RoleMiddleware::deny('You can only cancel your own registration.');
                }

                $updated = $registrationService->updateRegistration(
                    (int)$id,
                    ['status' => 'cancelled']
                );
            }

            if (!$updated) {
                Flight::json([
                    'error' => 'Registration was not updated.'
                ], 400);
                return;
            }

            Flight::json(['message' => 'Registration updated'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    // Only admins can permanently delete registrations.
    Flight::route('DELETE /@id', function ($id) use ($registrationService) {
        $deleted = $registrationService->deleteRegistration((int)$id);

        if (!$deleted) {
            Flight::json(['error' => 'Registration not found'], 404);
            return;
        }

        Flight::json(['message' => 'Registration deleted'], 200);
    })->addMiddleware(new RoleMiddleware('admin'));

}, [AuthMiddleware::class]);
