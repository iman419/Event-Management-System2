<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseDao.php';

/**
 * Data access object for the events table.
 * Only listed columns may be inserted or updated through this class.
 */
final class EventDao extends BaseDao
{
    public function __construct(?PDO $connection = null)
    {
        $this->table = 'events';
        $this->primaryKey = 'event_id';
        $this->allowedColumns = ['category_id', 'venue_id', 'title', 'description', 'event_date', 'created_by'];
        parent::__construct($connection);
    }

    private const SELECT_WITH_NAMES =
        'SELECT e.*, c.name AS category_name, v.name AS venue_name,
                v.address AS venue_address, v.city AS venue_city
         FROM events e
         JOIN categories c ON c.category_id = e.category_id
         JOIN venues v ON v.venue_id = e.venue_id';

    /** Events with category and venue names, nearest date first. */
    public function findAll(): array
    {
        return $this->connection
            ->query(self::SELECT_WITH_NAMES . ' ORDER BY e.event_date')
            ->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->connection->prepare(
            self::SELECT_WITH_NAMES . ' WHERE e.event_id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }
}
