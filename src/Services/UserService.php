<?php
/**
 * UserService - Business logic for user operations
 */

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

class UserService
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Get user by ID
     */
    public function getUserById(int $userId): ?array
    {
        return $this->userRepository->find($userId);
    }

    /**
     * Search users by query
     */
    public function searchUsers(string $query): array
    {
        return $this->userRepository->search($query);
    }

    /**
     * Get all active users
     */
    public function getAllActiveUsers(): array
    {
        return $this->userRepository->findAllActive();
    }
}
