<?php
/**
 * NotificationService - Business logic for notification generation (NOT sending)
 * CRITICAL: This service ONLY generates notification records in DB
 * Actual sending is handled asynchronously by workers
 */

declare(strict_types=1);

namespace App\Services;

use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;

class NotificationService
{
    private NotificationRepository $notificationRepository;
    private UserRepository $userRepository;

    public function __construct(
        NotificationRepository $notificationRepository,
        UserRepository $userRepository
    ) {
        $this->notificationRepository = $notificationRepository;
        $this->userRepository = $userRepository;
    }

    /**
     * Generate notification when task is assigned
     * Creates single notification for assigned user
     */
    public function generateTaskAssignedNotification(int $taskId, int $assignedUserId, string $taskTitle, string $creatorName): void
    {
        $this->notificationRepository->create([
            'user_id' => $assignedUserId,
            'type' => 'task_assigned',
            'title' => 'Nueva tarea asignada',
            'message' => sprintf('%s te asignó la tarea: %s', $creatorName, $taskTitle),
            'related_type' => 'task',
            'related_id' => $taskId,
        ]);
    }

    /**
     * Generate notification when task is completed
     * Creates single notification for task creator
     */
    public function generateTaskCompletedNotification(int $taskId, int $creatorUserId, string $taskTitle, string $completedByName): void
    {
        $this->notificationRepository->create([
            'user_id' => $creatorUserId,
            'type' => 'task_completed',
            'title' => 'Tarea completada',
            'message' => sprintf('%s completó la tarea: %s', $completedByName, $taskTitle),
            'related_type' => 'task',
            'related_id' => $taskId,
        ]);
    }

    /**
     * Generate calendar alert notifications for all users
     * Fan-out: creates notification for EACH active user
     * Used for global events OR events with specific user targeting
     *
     * @param int $eventId Calendar event ID
     * @param string $eventTitle Event title
     * @param string $alertType 'calendar_alert_90' or 'calendar_alert_30'
     * @param int $daysAhead Number of days ahead (90 or 30)
     */
    public function generateCalendarAlertNotifications(
        int $eventId,
        string $eventTitle,
        string $alertType,
        int $daysAhead
    ): int {
        // Check if notifications already generated for this event and type (prevent duplicates)
        if ($this->notificationRepository->existsForEventAndType($eventId, $alertType)) {
            return 0; // Already generated, skip
        }

        // Get all active users for fan-out
        $users = $this->userRepository->findAllActive();

        if (empty($users)) {
            return 0;
        }

        // Prepare bulk insert rows
        $notifications = [];
        $message = sprintf('Recordatorio: "%s" se acerca en %d días', $eventTitle, $daysAhead);

        foreach ($users as $user) {
            $notifications[] = [
                'user_id' => $user['id'],
                'type' => $alertType,
                'title' => 'Recordatorio de evento',
                'message' => $message,
                'related_type' => 'calendar_event',
                'related_id' => $eventId,
            ];
        }

        // Bulk insert with transaction
        $this->notificationRepository->bulkInsert($notifications);

        return count($notifications);
    }

    /**
     * Get user's notifications (for web UI)
     */
    public function getUserNotifications(int $userId, bool $unreadOnly = false): array
    {
        return $this->notificationRepository->findByUser($userId, $unreadOnly);
    }

    /**
     * Mark notification as read (user action)
     */
    public function markAsRead(int $notificationId): bool
    {
        return $this->notificationRepository->markAsRead($notificationId);
    }

    /**
     * Get unsent notifications for worker processing
     * This is called by CLI workers, not web requests
     */
    public function getUnsentNotifications(int $limit = 100): array
    {
        return $this->notificationRepository->findUnsent($limit);
    }

    /**
     * Mark notification as sent (called by worker after successful delivery)
     */
    public function markAsSent(int $notificationId): bool
    {
        return $this->notificationRepository->markAsSent($notificationId);
    }
}
