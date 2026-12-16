<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseDao.php';

/**
 * Data access object for the reviews table.
 * Only listed columns may be inserted or updated through this class.
 */
final class ReviewDao extends BaseDao
{
    public function __construct(?PDO $connection = null)
    {
        $this->table = 'reviews';
        $this->primaryKey = 'review_id';
        $this->allowedColumns = ['user_id', 'event_id', 'rating', 'comment'];
        parent::__construct($connection);
    }

    /** Reviews with event title and author name. */
    public function findAll(): array
    {
        $sql = 'SELECT r.*, e.title AS event_title, u.full_name AS user_name
                FROM reviews r
                JOIN events e ON e.event_id = r.event_id
                JOIN users u ON u.user_id = r.user_id
                ORDER BY r.review_id DESC';

        return $this->connection->query($sql)->fetchAll();
    }
}
