<?php

declare(strict_types=1);

require_once __DIR__ . '/../services/CategoryService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

$categoryService = new CategoryService();

// Public routes: everyone can view categories.
Flight::route('GET /categories', function () use ($categoryService) {
    Flight::json($categoryService->getAllCategories(), 200);
});

Flight::route('GET /categories/@id', function ($id) use ($categoryService) {
    $category = $categoryService->getCategoryById((int)$id);

    if (!$category) {
        Flight::json(['error' => 'Category not found'], 404);
        return;
    }

    Flight::json($category, 200);
});

// Admin-only routes: create, update and delete categories.
Flight::group('/categories', function () use ($categoryService) {

    Flight::route('POST /', function () use ($categoryService) {
        try {
            $data = Flight::request()->data->getData();
            $id = $categoryService->createCategory($data);

            Flight::json([
                'message' => 'Category created',
                'id' => $id
            ], 201);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('PUT /@id', function ($id) use ($categoryService) {
        try {
            $data = Flight::request()->data->getData();
            $updated = $categoryService->updateCategory((int)$id, $data);

            if (!$updated) {
                Flight::json(['error' => 'Category not found'], 404);
                return;
            }

            Flight::json(['message' => 'Category updated'], 200);

        } catch (InvalidArgumentException $e) {
            Flight::json(['error' => $e->getMessage()], 400);
        }
    });

    Flight::route('DELETE /@id', function ($id) use ($categoryService) {
        $deleted = $categoryService->deleteCategory((int)$id);

        if (!$deleted) {
            Flight::json(['error' => 'Category not found'], 404);
            return;
        }

        Flight::json(['message' => 'Category deleted'], 200);
    });

}, [AuthMiddleware::class, new RoleMiddleware('admin')]);
