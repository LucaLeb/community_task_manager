<?php
/**
 * CalendarEventRepository - Data access for calendar_events table
 */

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class CalendarEventRepository implements RepositoryInterface
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Find event by ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT ce.*, u.display_name as creator_name
                FROM calendar_events ce
                LEFT JOIN users u ON ce.created_by = u.id
                WHERE ce.id = ?";

        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Find all active events visible to user
     * Returns global events + personal events created by user
     */
    public function findAllActive(int $userId): array
    {
        $sql = "SELECT ce.*, u.display_name as creator_name
                FROM calendar_events ce
                LEFT JOIN users u ON ce.created_by = u.id
                WHERE ce.active = 1
                  AND (ce.is_global = 1 OR ce.created_by = ?)
                ORDER BY ce.event_month ASC, ce.event_day ASC";

        return $this->db->fetchAll($sql, [$userId]);
    }

    /**
     * Find all active events (for internal use)
     */
    public function findAll(): array
    {
        $sql = "SELECT ce.*, u.display_name as creator_name
                FROM calendar_events ce
                LEFT JOIN users u ON ce.created_by = u.id
                WHERE ce.active = 1
                ORDER BY ce.event_month ASC, ce.event_day ASC";

        return $this->db->fetchAll($sql);
    }

    /**
     * Create new event
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO calendar_events
                (title, description, event_month, event_day, is_global, created_by, active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 1, NOW(), NOW())";

        $this->db->execute($sql, [
            $data['title'],
            $data['description'],
            $data['event_month'],
            $data['event_day'],
            $data['is_global'] ? 1 : 0,
            $data['created_by'],
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Update event (not used in PASO 7)
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE calendar_events
                SET title = ?,
                    description = ?,
                    event_month = ?,
                    event_day = ?,
                    is_global = ?,
                    updated_at = NOW()
                WHERE id = ?";

        $affected = $this->db->execute($sql, [
            $data['title'],
            $data['description'],
            $data['event_month'],
            $data['event_day'],
            $data['is_global'] ? 1 : 0,
            $id,
        ]);

        return $affected > 0;
    }

    /**
     * Soft delete event (set active = 0)
     */
    public function delete(int $id): bool
    {
        return $this->deactivate($id);
    }

    /**
     * Deactivate event (soft delete)
     */
    public function deactivate(int $id): bool
    {
        $sql = "UPDATE calendar_events
                SET active = 0,
                    updated_at = NOW()
                WHERE id = ?";

        $affected = $this->db->execute($sql, [$id]);
        return $affected > 0;
    }

    /**
     * Find events by month and day (for alert generation in future)
     */
    public function findByMonthDay(int $month, int $day): array
    {
        $sql = "SELECT ce.*, u.display_name as creator_name
                FROM calendar_events ce
                LEFT JOIN users u ON ce.created_by = u.id
                WHERE ce.active = 1
                  AND ce.event_month = ?
                  AND ce.event_day = ?";

        return $this->db->fetchAll($sql, [$month, $day]);
    }
}
