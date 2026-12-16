<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/VenueService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

$venueService = new VenueService();

// Public routes: everyone can view venues.
Flight::route('GET /venues', function () use ($venueService) {
    Flight::json($venueService->getAllVenues(), 200);
});

Flight::route('GET /venues/@id', function ($id) use ($venueService) {
    try {
        $venue = $venueService->getVenueById((int)$id);

        if (!$venue) {
            Flight::json(['error' => 'Venue not found'], 404);
            return;
        }

        Flight::json($venue, 200);

    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

// Admin-only routes: create, update and delete venues.
Flight::group('/venues', function () use ($venueService) {

    Flight::route('POST /', function () use ($venueService) {
        try {
            $data = Flight::request()->data->getData();
            $id = $venueService->createVenue($data);

            Flight::json([
                'message' => 'Venue created',
                'id' => $id
            ], 201);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('PUT /@id', function ($id) use ($venueService) {
        try {
            $data = Flight::request()->data->getData();
            $updated = $venueService->updateVenue((int)$id, $data);

            if (!$updated) {
                Flight::json(['error' => 'Venue not found'], 404);
                return;
            }

            Flight::json(['message' => 'Venue updated'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('DELETE /@id', function ($id) use ($venueService) {
        try {
            $deleted = $venueService->deleteVenue((int)$id);

            if (!$deleted) {
                Flight::json(['error' => 'Venue not found'], 404);
                return;
            }

            Flight::json(['message' => 'Venue deleted'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

}, [AuthMiddleware::class, new RoleMiddleware('admin')]);
