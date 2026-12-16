<?php

declare(strict_types=1);

require_once __DIR__ . '/../dao/RegistrationDao.php';
require_once __DIR__ . '/../dao/EventDao.php';

class RegistrationService
{
    private RegistrationDao $registrationDao;
    private EventDao $eventDao;

    public function __construct(?RegistrationDao $registrationDao = null, ?EventDao $eventDao = null)
    {
        $this->registrationDao = $registrationDao ?? new RegistrationDao();
        $this->eventDao = $eventDao ?? new EventDao();
    }

    public function getAllRegistrations(): array
    {
        return $this->registrationDao->findAll();
    }

    /**
     * A user registers for an event. Admins use createRegistration() directly.
     */
    public function registerUserForEvent(int $userId, int $eventId): int
    {
        $event = $this->eventDao->findById($eventId);

        if ($event === null) {
            throw new InvalidArgumentException('The selected event does not exist.');
        }

        if (strtotime($event['event_date']) < time()) {
            throw new InvalidArgumentException('Registration is closed because the event has already started.');
        }

        // The database allows one registration per user and event,
        // so a cancelled registration is activated again instead of creating a new one.
        $existing = $this->registrationDao->findByUserAndEvent($userId, $eventId);

        if ($existing !== null && $existing['status'] === 'cancelled') {
            $this->registrationDao->update((int)$existing['registration_id'], ['status' => 'registered']);

            return (int)$existing['registration_id'];
        }

        if ($existing !== null) {
            throw new InvalidArgumentException('You are already registered for this event.');
        }

        return $this->createRegistration(['user_id' => $userId, 'event_id' => $eventId]);
    }

    public function getRegistrationById(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid registration ID.');
        }

        return $this->registrationDao->findById($id);
    }

    public function createRegistration(array $data): int
    {
        if (empty($data['user_id']) || empty($data['event_id'])) {
            throw new InvalidArgumentException('User ID and event ID are required.');
        }

        if ((int)$data['user_id'] <= 0 || (int)$data['event_id'] <= 0) {
            throw new InvalidArgumentException('Invalid user or event ID.');
        }

        $status = $data['status'] ?? 'registered';

        if (!in_array($status, ['registered', 'cancelled', 'attended'], true)) {
            throw new InvalidArgumentException('Invalid registration status.');
        }

        $registrationData = [
            'user_id' => (int)$data['user_id'],
            'event_id' => (int)$data['event_id'],
            'status' => $status
        ];

        try {
            return $this->registrationDao->create($registrationData);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('This user is already registered for the event, or the user or event does not exist.');
            }

            throw $e;
        }
    }

    public function updateRegistration(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid registration ID.');
        }

        if (isset($data['user_id']) && (int)$data['user_id'] <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        if (isset($data['event_id']) && (int)$data['event_id'] <= 0) {
            throw new InvalidArgumentException('Invalid event ID.');
        }

        if (isset($data['status']) && !in_array($data['status'], ['registered', 'cancelled', 'attended'], true)) {
            throw new InvalidArgumentException('Invalid registration status.');
        }

        try {
            return $this->registrationDao->update($id, $data);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('This user is already registered for the event, or the user or event does not exist.');
            }

            throw $e;
        }
    }

    public function deleteRegistration(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid registration ID.');
        }

        return $this->registrationDao->delete($id);
    }
}