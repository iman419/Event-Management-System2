<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseDao.php';

/**
 * Data access object for the registrations table.
 * Only listed columns may be inserted or updated through this class.
 */
final class RegistrationDao extends BaseDao
{
    public function __construct(?PDO $connection = null)
    {
        $this->table = 'registrations';
        $this->primaryKey = 'registration_id';
        $this->allowedColumns = ['user_id', 'event_id', 'status'];
        parent::__construct($connection);
    }

    /** Registrations with event and user names, used in the tables on the frontend. */
    public function findAll(): array
    {
        $sql = 'SELECT r.*, e.title AS event_title, e.event_date,
                       u.full_name AS user_name, u.email AS user_email
                FROM registrations r
                JOIN events e ON e.event_id = r.event_id
                JOIN users u ON u.user_id = r.user_id
                ORDER BY r.registration_id DESC';

        return $this->connection->query($sql)->fetchAll();
    }

    /** A user can have only one registration for an event (unique key in the database). */
    public function findByUserAndEvent(int $userId, int $eventId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT * FROM registrations WHERE user_id = :user_id AND event_id = :event_id'
        );
        $statement->execute(['user_id' => $userId, 'event_id' => $eventId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }
}
