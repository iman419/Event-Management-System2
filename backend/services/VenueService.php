<?php

declare(strict_types=1);

require_once __DIR__ . '/../dao/VenueDao.php';
require_once __DIR__ . '/Validator.php';

class VenueService
{
    private VenueDao $venueDao;

    public function __construct(?VenueDao $venueDao = null)
    {
        $this->venueDao = $venueDao ?? new VenueDao();
    }

    public function getAllVenues(): array
    {
        return $this->venueDao->findAll();
    }

    public function getVenueById(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid venue ID.');
        }

        return $this->venueDao->findById($id);
    }

    public function createVenue(array $data): int
    {
        $venueData = [
            'name' => Validator::text($data['name'] ?? '', 'Venue name', 150),
            'address' => Validator::text($data['address'] ?? '', 'Address', 255),
            'city' => Validator::text($data['city'] ?? '', 'City', 100)
        ];

        return $this->venueDao->create($venueData);
    }

    public function updateVenue(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid venue ID.');
        }

        // Field => [name in the error message, maximum length]
        $rules = ['name' => ['Venue name', 150], 'address' => ['Address', 255], 'city' => ['City', 100]];

        foreach ($rules as $field => [$label, $maxLength]) {
            if (isset($data[$field])) {
                $data[$field] = Validator::text($data[$field], $label, $maxLength);
            }
        }

        return $this->venueDao->update($id, $data);
    }

    public function deleteVenue(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid venue ID.');
        }

        try {
            return $this->venueDao->delete($id);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('This venue is used by events and cannot be deleted.');
            }

            throw $e;
        }
    }
}