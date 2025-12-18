<?php
/**
 * TaskRepository - Data access for tasks table
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class TaskRepository implements RepositoryInterface
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Find task by ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT t.*,
                       creator.username as creator_username,
                       creator.display_name as creator_display_name,
                       assignee.username as assignee_username,
                       assignee.display_name as assignee_display_name
                FROM tasks t
                INNER JOIN users creator ON t.created_by = creator.id
                INNER JOIN users assignee ON t.assigned_to = assignee.id
                WHERE t.id = ?
                LIMIT 1";

        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Find all tasks
     */
    public function findAll(): array
    {
        $sql = "SELECT t.*,
                       creator.display_name as creator_display_name,
                       assignee.display_name as assignee_display_name
                FROM tasks t
                INNER JOIN users creator ON t.created_by = creator.id
                INNER JOIN users assignee ON t.assigned_to = assignee.id
                ORDER BY t.created_at DESC";

        return $this->db->fetchAll($sql);
    }

    /**
     * Create new task
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO tasks (title, description, created_by, assigned_to, status)
                VALUES (?, ?, ?, ?, 'pending')";

        $this->db->execute($sql, [
            $data['title'],
            $data['description'],
            $data['created_by'],
            $data['assigned_to'],
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Update task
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

        $sql = "UPDATE tasks SET " . implode(', ', $fields) . " WHERE id = ?";
        return $this->db->execute($sql, $values) > 0;
    }

    /**
     * Delete task (not recommended - keep for historical record)
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM tasks WHERE id = ?";
        return $this->db->execute($sql, [$id]) > 0;
    }

    /**
     * Find tasks assigned to user
     */
    public function findByAssignedUser(int $userId, ?string $status = null): array
    {
        $sql = "SELECT t.*,
                       creator.username as creator_username,
                       creator.display_name as creator_display_name,
                       assignee.username as assignee_username,
                       assignee.display_name as assignee_display_name
                FROM tasks t
                INNER JOIN users creator ON t.created_by = creator.id
                INNER JOIN users assignee ON t.assigned_to = assignee.id
                WHERE t.assigned_to = ?";

        $params = [$userId];

        if ($status !== null) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY
                  CASE WHEN t.status = 'pending' THEN 0 ELSE 1 END,
                  t.created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Find tasks created by user
     */
    public function findByCreator(int $userId): array
    {
        $sql = "SELECT t.*,
                       creator.username as creator_username,
                       creator.display_name as creator_display_name,
                       assignee.username as assignee_username,
                       assignee.display_name as assignee_display_name
                FROM tasks t
                INNER JOIN users creator ON t.created_by = creator.id
                INNER JOIN users assignee ON t.assigned_to = assignee.id
                WHERE t.created_by = ?
                ORDER BY t.created_at DESC";

        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Mark task as completed
     */
    public function markAsCompleted(int $taskId, string $observations, ?float $amountSpent = null): bool
    {
        $sql = "UPDATE tasks
                SET status = 'completed',
                    completed_at = NOW(),
                    observations = ?,
                    amount_spent = ?
                WHERE id = ?
                AND status = 'pending'";

        $affected = $this->db->execute($sql, [
            $observations,
            $amountSpent,
            $taskId
        ]);

        return $affected > 0;
    }

    /**
     * Check if task can be completed by user (only assigned user)
     */
    public function canCompleteTask(int $taskId, int $userId): bool
    {
        $sql = "SELECT COUNT(*) as can_complete
                FROM tasks
                WHERE id = ?
                AND assigned_to = ?
                AND status = 'pending'";

        $result = $this->db->fetchOne($sql, [$taskId, $userId]);
        return ($result['can_complete'] ?? 0) > 0;
    }

    /**
     * Get task statistics for user
     */
    public function getStatsByUser(int $userId): array
    {
        $sql = "SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM tasks
                WHERE assigned_to = ?";

        return $this->db->fetchOne($sql, [$userId]) ?? [
            'total' => 0,
            'pending' => 0,
            'completed' => 0
        ];
    }
}
