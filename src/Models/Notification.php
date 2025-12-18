<?php
/**
 * Notification - Domain entity for notifications
 */

declare(strict_types=1);

namespace App\Models;

class Notification
{
    public int $id;
    public int $userId;
    public string $type;
    public string $title;
    public string $message;
    public string $relatedType;
    public int $relatedId;
    public bool $isRead;
    public bool $isSent;
    public string $deliveryChannel;
    public ?string $sentAt;
    public string $createdAt;
}
