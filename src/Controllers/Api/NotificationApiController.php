<?php
/**
 * NotificationApiController - API notification endpoints
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\NotificationService;

class NotificationApiController
{
    private NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * GET /api/notifications
     * Get notifications for authenticated user
     */
    public function index(Request $request, Response $response): void
    {
        $userId = $request->userId();

        if (!$userId) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'User not authenticated'
            ]);
            return;
        }

        // Get filter for unread only
        $unreadOnly = $request->get('unread_only') === '1' || $request->get('unread_only') === 'true';

        // Get notifications
        $notifications = $this->notificationService->getUserNotifications($userId, $unreadOnly);

        // Calculate counts
        $unreadCount = 0;
        foreach ($notifications as $notification) {
            if (!$notification['is_read']) {
                $unreadCount++;
            }
        }

        $response->json([
            'success' => true,
            'data' => [
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
                'total_count' => count($notifications)
            ]
        ]);
    }

    /**
     * POST /api/notifications/{id}/read
     * Mark notification as read
     */
    public function markAsRead(Request $request, Response $response): void
    {
        $userId = $request->userId();

        if (!$userId) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'User not authenticated'
            ]);
            return;
        }

        $notificationId = (int)$request->param('id', 0);

        if ($notificationId <= 0) {
            $response->setStatusCode(400)->json([
                'success' => false,
                'error' => 'Invalid notification ID',
                'message' => 'Notification ID is required'
            ]);
            return;
        }

        // Mark as read
        $success = $this->notificationService->markAsRead($notificationId);

        if (!$success) {
            $response->setStatusCode(404)->json([
                'success' => false,
                'error' => 'Notification not found',
                'message' => 'Could not mark notification as read'
            ]);
            return;
        }

        $response->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }
}
