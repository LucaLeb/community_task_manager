<?php
/**
 * UserRepository - Data access for users table
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class UserRepository implements RepositoryInterface
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Find user by ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM users WHERE id = ? LIMIT 1";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Find all users
     */
    public function findAll(): array
    {
        $sql = "SELECT id, username, display_name, email, role, is_active, created_at
                FROM users
                ORDER BY created_at DESC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Create new user
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO users (username, display_name, email, password_hash, role, is_active)
                VALUES (?, ?, ?, ?, ?, ?)";

        $this->db->execute($sql, [
            $data['username'],
            $data['display_name'],
            $data['email'],
            $data['password_hash'],
            $data['role'] ?? 'user',
            $data['is_active'] ?? 1,
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Update user
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $values = [];

        foreach ($data as $key => $value) {
            $fields[] = "{$key} = ?";
            $values[] = $value;
        }

        $values[] = $id;

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->execute($sql, $values) > 0;
    }

    /**
     * Delete user (soft delete recommended but not implemented)
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM users WHERE id = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }

    /**
     * Find user by username
     */
    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT * FROM users WHERE username = ? LIMIT 1";
        return $this->db->fetchOne($sql, [$username]);
    }

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT * FROM users WHERE email = ? LIMIT 1";
        return $this->db->fetchOne($sql, [$email]);
    }

    /**
     * Check if username exists
     */
    public function usernameExists(string $username): bool
    {
        $sql = "SELECT COUNT(*) as count FROM users WHERE username = ?";
        $result = $this->db->fetchOne($sql, [$username]);
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Check if email exists
     */
    public function emailExists(string $email): bool
    {
        $sql = "SELECT COUNT(*) as count FROM users WHERE email = ?";
        $result = $this->db->fetchOne($sql, [$email]);
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Get all active users (for notifications fan-out)
     */
    public function findAllActive(): array
    {
        $sql = "SELECT id, username, display_name, email
                FROM users
                WHERE is_active = 1
                ORDER BY username ASC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Search users by username or display name
     */
    public function search(string $query): array
    {
        $searchTerm = "%{$query}%";
        $sql = "SELECT id, username, display_name, email
                FROM users
                WHERE is_active = 1
                AND (username LIKE ? OR display_name LIKE ?)
                ORDER BY username ASC
                LIMIT 50";

        return $this->db->fetchAll($sql, [$searchTerm, $searchTerm]);
    }

    /**
     * Update FCM token for push notifications
     */
    public function updateFcmToken(int $userId, ?string $fcmToken): bool
    {
        $sql = "UPDATE users SET fcm_token = ? WHERE id = ?";
        $affected = $this->db->execute($sql, [$fcmToken, $userId]);
        return $affected > 0;
    }

    /**
     * Get FCM token for user
     */
    public function getFcmToken(int $userId): ?string
    {
        $sql = "SELECT fcm_token FROM users WHERE id = ?";
        $result = $this->db->fetchOne($sql, [$userId]);
        return $result['fcm_token'] ?? null;
    }

    /**
     * Invalidate FCM token (on permanent errors from FCM)
     */
    public function invalidateFcmToken(string $fcmToken): bool
    {
        $sql = "UPDATE users SET fcm_token = NULL WHERE fcm_token = ?";
        $affected = $this->db->execute($sql, [$fcmToken]);
        return $affected > 0;
    }
}
