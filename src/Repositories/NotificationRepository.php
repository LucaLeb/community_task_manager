<?php
/**
 * NotificationRepository - Data access for notifications table
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class NotificationRepository implements RepositoryInterface
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Find notification by ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM notifications WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Find all notifications (for admin use)
     */
    public function findAll(): array
    {
        $sql = "SELECT * FROM notifications ORDER BY created_at DESC LIMIT 1000";
        return $this->db->fetchAll($sql);
    }

    /**
     * Create single notification
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO notifications
                (user_id, type, title, message, related_type, related_id, is_read, is_sent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 0, 0, NOW())";

        $this->db->execute($sql, [
            $data['user_id'],
            $data['type'],
            $data['title'],
            $data['message'],
            $data['related_type'] ?? null,
            $data['related_id'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Bulk insert notifications (for fan-out to multiple users)
     * Uses transaction for atomicity
     */
    public function bulkInsert(array $rows): bool
    {
        if (empty($rows)) {
            return true;
        }

        $this->db->beginTransaction();

        try {
            $sql = "INSERT INTO notifications
                    (user_id, type, title, message, related_type, related_id, is_read, is_sent, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 0, 0, NOW())";

            foreach ($rows as $row) {
                $this->db->execute($sql, [
                    $row['user_id'],
                    $row['type'],
                    $row['title'],
                    $row['message'],
                    $row['related_type'] ?? null,
                    $row['related_id'] ?? null,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Find unsent notifications for worker processing
     * Uses idx_unsent index for performance
     */
    public function findUnsent(int $limit = 100): array
    {
        $sql = "SELECT * FROM notifications
                WHERE is_sent = 0
                ORDER BY created_at ASC
                LIMIT ?";

        return $this->db->fetchAll($sql, [$limit]);
    }

    /**
     * Mark notification as sent (for worker after delivery)
     */
    public function markAsSent(int $id): bool
    {
        $sql = "UPDATE notifications
                SET is_sent = 1,
                    sent_at = NOW()
                WHERE id = ?";

        $affected = $this->db->execute($sql, [$id]);
        return $affected > 0;
    }

    /**
     * Check if notification exists for specific event and type
     * Prevents duplicate calendar alerts
     */
    public function existsForEventAndType(int $eventId, string $type): bool
    {
        $sql = "SELECT COUNT(*) as count
                FROM notifications
                WHERE related_type = 'calendar_event'
                  AND related_id = ?
                  AND type = ?";

        $result = $this->db->fetchOne($sql, [$eventId, $type]);
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Find notifications by user (for web UI)
     * Uses idx_user_unread index
     */
    public function findByUser(int $userId, bool $unreadOnly = false): array
    {
        $sql = "SELECT * FROM notifications
                WHERE user_id = ?";

        if ($unreadOnly) {
            $sql .= " AND is_read = 0";
        }

        $sql .= " ORDER BY created_at DESC LIMIT 50";

        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $id): bool
    {
        $sql = "UPDATE notifications
                SET is_read = 1
                WHERE id = ?";

        $affected = $this->db->execute($sql, [$id]);
        return $affected > 0;
    }

    /**
     * Update notification (not typically used)
     */
    public function update(int $id, array $data): bool
    {
        // Not implemented - notifications are immutable once created
        return false;
    }

    /**
     * Delete notification (soft delete via active flag could be added)
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM notifications WHERE id = ?";
        $affected = $this->db->execute($sql, [$id]);
        return $affected > 0;
    }
}
