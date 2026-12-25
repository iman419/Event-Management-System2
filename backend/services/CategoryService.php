<?php

declare(strict_types=1);

require_once __DIR__ . '/../dao/CategoryDao.php';
require_once __DIR__ . '/Validator.php';

class CategoryService
{
    private CategoryDao $categoryDao;

    public function __construct(?CategoryDao $categoryDao = null)
    {
        $this->categoryDao = $categoryDao ?? new CategoryDao();
    }

    public function getAllCategories(): array
    {
        return $this->categoryDao->findAll();
    }

    public function getCategoryById(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid category ID.');
        }

        return $this->categoryDao->findById($id);
    }

    public function createCategory(array $data): int
    {
        $categoryData = [
            'name' => Validator::text($data['name'] ?? '', 'Category name', 100),
            'description' => Validator::optionalText($data['description'] ?? '', 'Description', 1000)
        ];

        try {
            return $this->categoryDao->create($categoryData);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('A category with this name already exists.');
            }

            throw $e;
        }
    }

    public function updateCategory(int $id, array $data): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid category ID.');
        }

        if (isset($data['name'])) {
            $data['name'] = Validator::text($data['name'], 'Category name', 100);
        }

        if (array_key_exists('description', $data)) {
            $data['description'] = Validator::optionalText($data['description'], 'Description', 1000);
        }

        try {
            return $this->categoryDao->update($id, $data);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('A category with this name already exists.');
            }

            throw $e;
        }
    }

    public function deleteCategory(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid category ID.');
        }

        try {
            return $this->categoryDao->delete($id);
        } catch (PDOException $e) {
            if (BaseDao::isConstraintViolation($e)) {
                throw new InvalidArgumentException('This category is used by events and cannot be deleted.');
            }

            throw $e;
        }
    }
}