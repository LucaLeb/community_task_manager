<?php
/**
 * NotificationChannelInterface - Contract for notification delivery channels
 */

declare(strict_types=1);

namespace App\Core\Notifications;

interface NotificationChannelInterface
{
    /**
     * Send notification through this channel
     *
     * @param array $notification Notification data from database
     * @return bool True if sent successfully
     */
    public function send(array $notification): bool;

    /**
     * Get channel name
     *
     * @return string Channel identifier
     */
    public function getName(): string;
}
