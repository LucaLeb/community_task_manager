<?php
/**
 * WebChannel - Web notification channel (placeholder)
 * In production, this would integrate with WebSockets, SSE, or polling
 */

declare(strict_types=1);

namespace App\Core\Notifications;

class WebChannel implements NotificationChannelInterface
{
    /**
     * Send notification through web channel
     * Currently a placeholder - notifications are stored in DB and pulled by frontend
     *
     * Future implementations:
     * - WebSocket push
     * - Server-Sent Events (SSE)
     * - Long polling
     * - Browser push notifications
     */
    public function send(array $notification): bool
    {
        // PLACEHOLDER: In production, this would:
        // 1. Push to WebSocket server
        // 2. Send browser push notification
        // 3. Update real-time dashboard

        // For now, notifications are already in DB and frontend polls them
        // So this is essentially a no-op that always succeeds

        // Log the "send" for debugging
        if (defined('DEBUG_NOTIFICATIONS') && DEBUG_NOTIFICATIONS) {
            error_log(sprintf(
                '[WebChannel] Notification #%d sent to user #%d: %s',
                $notification['id'],
                $notification['user_id'],
                $notification['title']
            ));
        }

        return true;
    }

    /**
     * Get channel name
     */
    public function getName(): string
    {
        return 'web';
    }
}
