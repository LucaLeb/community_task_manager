<?php
/**
 * PushChannel - Mobile push notification channel via Firebase Cloud Messaging
 * Sends push notifications to Android devices with registered FCM tokens
 */

declare(strict_types=1);

namespace App\Core\Notifications;

use App\Services\Push\FcmService;
use App\Repositories\UserRepository;

class PushChannel implements NotificationChannelInterface
{
    private FcmService $fcmService;
    private UserRepository $userRepository;

    public function __construct(FcmService $fcmService, UserRepository $userRepository)
    {
        $this->fcmService = $fcmService;
        $this->userRepository = $userRepository;
    }

    /**
     * Send notification through push channel
     *
     * @param array $notification Notification data from database
     * @return bool True if sent successfully (or user has no FCM token)
     */
    public function send(array $notification): bool
    {
        $userId = $notification['user_id'];

        // Get user's FCM token
        $fcmToken = $this->userRepository->getFcmToken($userId);

        // User has no FCM token registered - skip silently (not an error)
        if (empty($fcmToken)) {
            return true;
        }

        // Send push notification via FCM
        $result = $this->fcmService->sendToDevice($fcmToken, [
            'title' => $notification['title'],
            'message' => $notification['message'],
            'type' => $notification['type'],
            'related_id' => $notification['related_id'],
            'related_type' => $notification['related_type'],
        ]);

        // Handle permanent FCM errors (invalid token)
        if (!$result['success'] && $result['is_permanent']) {
            // Invalidate the token in database
            $this->userRepository->invalidateFcmToken($fcmToken);

            // Log for monitoring
            error_log(sprintf(
                '[PushChannel] Invalidated FCM token for user #%d: %s',
                $userId,
                $result['error'] ?? 'Unknown error'
            ));

            // Return true to mark notification as sent (avoid retries)
            return true;
        }

        // Log temporary failures for monitoring
        if (!$result['success']) {
            error_log(sprintf(
                '[PushChannel] Temporary FCM failure for user #%d: %s',
                $userId,
                $result['error'] ?? 'Unknown error'
            ));
        }

        // Return success status
        return $result['success'];
    }

    /**
     * Get channel name
     */
    public function getName(): string
    {
        return 'push';
    }
}
