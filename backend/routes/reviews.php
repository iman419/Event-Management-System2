<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/ReviewService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

$reviewService = new ReviewService();

// Public routes: everyone can view reviews.
Flight::route('GET /reviews', function () use ($reviewService) {
    Flight::json($reviewService->getAllReviews(), 200);
});

Flight::route('GET /reviews/@id', function ($id) use ($reviewService) {
    try {
        $review = $reviewService->getReviewById((int)$id);

        if (!$review) {
            Flight::json(['error' => 'Review not found'], 404);
            return;
        }

        Flight::json($review, 200);

    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

// Authenticated routes.
Flight::group('/reviews', function () use ($reviewService) {

    // A logged-in user can create a review only as themselves.
    Flight::route('POST /', function () use ($reviewService) {
        try {
            $data = Flight::request()->data->getData();
            $user = Flight::get('user');

            $id = $reviewService->createReview([
                'user_id' => (int)$user['user_id'],
                'event_id' => $data['event_id'] ?? null,
                'rating' => $data['rating'] ?? null,
                'comment' => $data['comment'] ?? null
            ]);

            Flight::json([
                'message' => 'Review created',
                'id' => $id
            ], 201);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    // Users can update their own reviews.
    // Admins can update any review.
    Flight::route('PUT /@id', function ($id) use ($reviewService) {
        try {
            $review = $reviewService->getReviewById((int)$id);

            if (!$review) {
                Flight::json(['error' => 'Review not found'], 404);
                return;
            }

            $user = Flight::get('user');
            $data = Flight::request()->data->getData();

            RoleMiddleware::requireOwnerOrAdmin((int)$review['user_id']);

            // Regular users can change only rating and comment.
            if ($user['role'] !== 'admin') {
                $data = array_intersect_key($data, array_flip([
                    'rating',
                    'comment'
                ]));
            }

            if (empty($data)) {
                Flight::json(['error' => 'No valid fields provided.'], 400);
                return;
            }

            $updated = $reviewService->updateReview((int)$id, $data);

            if (!$updated) {
                Flight::json(['error' => 'Review was not updated.'], 400);
                return;
            }

            Flight::json(['message' => 'Review updated'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    // Users can delete their own reviews.
    // Admins can delete any review.
    Flight::route('DELETE /@id', function ($id) use ($reviewService) {
        try {
            $review = $reviewService->getReviewById((int)$id);

            if (!$review) {
                Flight::json(['error' => 'Review not found'], 404);
                return;
            }

            RoleMiddleware::requireOwnerOrAdmin((int)$review['user_id']);

            $deleted = $reviewService->deleteReview((int)$id);

            if (!$deleted) {
                Flight::json(['error' => 'Review was not deleted.'], 400);
                return;
            }

            Flight::json(['message' => 'Review deleted'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

}, [AuthMiddleware::class]);
