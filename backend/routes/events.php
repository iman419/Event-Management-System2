<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/EventService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

$eventService = new EventService();

// Public routes: everyone can view events.
Flight::route('GET /events', function () use ($eventService) {
    Flight::json($eventService->getAllEvents(), 200);
});

Flight::route('GET /events/@id', function ($id) use ($eventService) {
    try {
        $event = $eventService->getEventById((int)$id);

        if (!$event) {
            Flight::json(['error' => 'Event not found'], 404);
            return;
        }

        Flight::json($event, 200);

    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

// Admin-only routes: create, update and delete events.
Flight::group('/events', function () use ($eventService) {

    Flight::route('POST /', function () use ($eventService) {
        try {
            $data = Flight::request()->data->getData();
            $data['created_by'] = Flight::get('user')['user_id'];
            $id = $eventService->createEvent($data);

            Flight::json([
                'message' => 'Event created',
                'id' => $id
            ], 201);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('PUT /@id', function ($id) use ($eventService) {
        try {
            $data = Flight::request()->data->getData();
            $updated = $eventService->updateEvent((int)$id, $data);

            if (!$updated) {
                Flight::json(['error' => 'Event not found'], 404);
                return;
            }

            Flight::json(['message' => 'Event updated'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('DELETE /@id', function ($id) use ($eventService) {
        try {
            $deleted = $eventService->deleteEvent((int)$id);

            if (!$deleted) {
                Flight::json(['error' => 'Event not found'], 404);
                return;
            }

            Flight::json(['message' => 'Event deleted'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

}, [AuthMiddleware::class, new RoleMiddleware('admin')]);
