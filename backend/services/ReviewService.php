<?php

declare(strict_types=1);

require_once __DIR__ . '/../dao/ReviewDao.php';
require_once __DIR__ . '/Validator.php';

class ReviewService
{
    private ReviewDao $reviewDao;

    public function __construct(?ReviewDao $reviewDao = null)
    {
        $this->reviewDao = $reviewDao ?? new ReviewDao();
    }

    public function getAllReviews(): array
    {
        return $this->reviewDao->findAll();
    }

    public function getReviewById(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid review ID.');
        }

        return $this->reviewDao->findById($id);
    }

    public function createReview(array $data): int
    {
        if (empty($data['user_id']) || empty($data['event_id']) || !isset($data['rating'])) {
            throw new InvalidArgumentException('User ID, event ID and rating are required.');
        }

        if ((int)$data['user_id'] <= 0 || (int)$data['event_id'] <= 0) {
            throw new InvalidArgumentException('Invalid user or event ID.');
        }

        $reviewData = [
            'user_id' => (int)$data['user_id'],
            'event_id' => (int)$data['event_id'],
            'rating' => Validator::integerInRange($data['rating'], 'Rating', 1, 5),
            'comment' => Validator::optionalText($data['comment'] ?? '', 'Comment', 1000)
        ];

        try {
            return $this->reviewDao->create($reviewData);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('You have already reviewed this event, or the event does not exist.');
            }

            throw $e;
        }
    }

    public function updateReview(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid review ID.');
        }

        if (isset($data['user_id']) && (int)$data['user_id'] <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        if (isset($data['event_id']) && (int)$data['event_id'] <= 0) {
            throw new InvalidArgumentException('Invalid event ID.');
        }

        if (isset($data['rating'])) {
            $data['rating'] = Validator::integerInRange($data['rating'], 'Rating', 1, 5);
        }

        if (array_key_exists('comment', $data)) {
            $data['comment'] = Validator::optionalText($data['comment'], 'Comment', 1000);
        }

        try {
            return $this->reviewDao->update($id, $data);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('The event does not exist or this user has already reviewed it.');
            }

            throw $e;
        }
    }

    public function deleteReview(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid review ID.');
        }

        return $this->reviewDao->delete($id);
    }
}