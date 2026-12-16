<?php

declare(strict_types=1);

require_once __DIR__ . '/../dao/UserDao.php';

class UserService
{
    private UserDao $userDao;

    public function __construct(?UserDao $userDao = null)
    {
        // Use the provided DAO or create a new one.
        $this->userDao = $userDao ?? new UserDao();
    }

    /**
     * Return all users without exposing password hashes.
     */
    public function getAllUsers(): array
    {
        $users = $this->userDao->findAll();

        return array_map([$this, 'removePasswordHash'], $users);
    }

    /**
     * Find a user by ID without exposing the password hash.
     */
    public function getUserById(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        $user = $this->userDao->findById($id);

        return $user === null ? null : $this->removePasswordHash($user);
    }

    /**
     * Create a user. The role is a separate parameter and is never read from $data,
     * so public registration always creates a regular "user".
     */
    public function createUser(array $data, string $role = 'user'): int
    {
        if (!in_array($role, ['user', 'admin'], true)) {
            throw new InvalidArgumentException('Invalid user role.');
        }

        $fullName = trim($data['full_name'] ?? $data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if ($fullName === '' || $email === '' || $password === '') {
            throw new InvalidArgumentException(
                'Full name, email and password are required.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Password must be at least 8 characters long.'
            );
        }

        if ($this->userDao->findByEmail($email) !== null) {
            throw new InvalidArgumentException('An account with this email already exists.');
        }

        // Hash the password before storing it in the database.
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            throw new RuntimeException('Password hashing failed.');
        }

        $userData = [
            'full_name' => $fullName,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role
        ];

        return $this->userDao->create($userData);
    }

    /**
     * Authenticate a user using email and password.
     * Returns safe user data if credentials are correct.
     */
    public function authenticateUser(string $email, string $password): ?array
    {
        $email = trim($email);

        if ($email === '' || $password === '') {
            return null;
        }

        // Find the account using its email address.
        $user = $this->userDao->findByEmail($email);

        if ($user === null) {
            return null;
        }

        // Compare the submitted password with the stored password hash.
        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }

        // Never return the password hash to the frontend.
        return $this->removePasswordHash($user);
    }

    /**
     * Update an existing user. The route is available only to admins.
     * $currentUserId is the admin who sent the request.
     */
    public function updateUser(int $id, array $data, int $currentUserId): bool
    {
        // The hash can be set only through the password field below.
        unset($data['password_hash']);

        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        if (isset($data['email'])) {
            $data['email'] = trim($data['email']);

            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Invalid email address.');
            }

            $existing = $this->userDao->findByEmail($data['email']);

            if ($existing !== null && (int)$existing['user_id'] !== $id) {
                throw new InvalidArgumentException('An account with this email already exists.');
            }
        }

        if (isset($data['full_name'])) {
            $data['full_name'] = trim($data['full_name']);

            if ($data['full_name'] === '') {
                throw new InvalidArgumentException('Full name cannot be empty.');
            }
        }

        // Hash a new password before updating the database.
        if (isset($data['password'])) {
            if (strlen($data['password']) < 8) {
                throw new InvalidArgumentException(
                    'Password must be at least 8 characters long.'
                );
            }

            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

            if ($passwordHash === false) {
                throw new RuntimeException('Password hashing failed.');
            }

            $data['password_hash'] = $passwordHash;
            unset($data['password']);
        }

        if (isset($data['role']) && !in_array($data['role'], ['user', 'admin'], true)) {
            throw new InvalidArgumentException('Invalid user role.');
        }

        // Prevent an admin from locking themselves out of the admin panel.
        if ($id === $currentUserId && ($data['role'] ?? 'admin') !== 'admin') {
            throw new InvalidArgumentException('You cannot remove your own admin role.');
        }

        return $this->userDao->update($id, $data);
    }

    /**
     * Delete a user by ID. Admins cannot delete their own account.
     */
    public function deleteUser(int $id, int $currentUserId): bool
    {
        if ($id === $currentUserId) {
            throw new InvalidArgumentException('You cannot delete your own account.');
        }

        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid user ID.');
        }

        return $this->userDao->delete($id);
    }

    /**
     * Remove the password hash before returning user data.
     */
    private function removePasswordHash(array $user): array
    {
        unset($user['password_hash']);

        return $user;
    }
}
