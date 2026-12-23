<?php

declare(strict_types=1);

require_once __DIR__ . '/../dao/EventDao.php';
require_once __DIR__ . '/Validator.php';

class EventService
{
    private EventDao $eventDao;

    public function __construct(?EventDao $eventDao = null)
    {
        $this->eventDao = $eventDao ?? new EventDao();
    }

    public function getAllEvents(): array
    {
        return $this->eventDao->findAll();
    }

    public function getEventById(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid event ID.');
        }

        return $this->eventDao->findById($id);
    }

    public function createEvent(array $data): int
    {
        $requiredFields = ['category_id', 'venue_id', 'title', 'description', 'event_date'];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
                throw new InvalidArgumentException("$field is required.");
            }
        }

        if ((int)$data['category_id'] <= 0 || (int)$data['venue_id'] <= 0) {
            throw new InvalidArgumentException('Invalid category or venue ID.');
        }

        $eventData = [
            'category_id' => (int)$data['category_id'],
            'venue_id' => (int)$data['venue_id'],
            'title' => Validator::text($data['title'], 'Title', 180),
            'description' => Validator::text($data['description'], 'Description', 2000),
            // A new event cannot be created in the past.
            'event_date' => Validator::dateTime($data['event_date'], 'event date', true)
        ];

        if (isset($data['created_by'])) {
            $eventData['created_by'] = (int)$data['created_by'];
        }

        try {
            return $this->eventDao->create($eventData);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('The selected category or venue does not exist.');
            }

            throw $e;
        }
    }

    public function updateEvent(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid event ID.');
        }

        if (isset($data['title'])) {
            $data['title'] = Validator::text($data['title'], 'Title', 180);
        }

        if (isset($data['description'])) {
            $data['description'] = Validator::text($data['description'], 'Description', 2000);
        }

        foreach (['category_id', 'venue_id', 'created_by'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = (int)$data[$field];

                if ($data[$field] <= 0) {
                    throw new InvalidArgumentException("Invalid $field.");
                }
            }
        }

        // Past dates are allowed here, so that an admin can still edit a past event.
        if (isset($data['event_date'])) {
            $data['event_date'] = Validator::dateTime($data['event_date'], 'event date');
        }

        try {
            return $this->eventDao->update($id, $data);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('The selected category or venue does not exist.');
            }

            throw $e;
        }
    }

    public function deleteEvent(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid event ID.');
        }

        return $this->eventDao->delete($id);
    }
}