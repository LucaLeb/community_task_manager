<?php
/**
 * CalendarEvent - Domain entity for calendar events
 */

declare(strict_types=1);

namespace App\Models;

class CalendarEvent
{
    public int $id;
    public string $title;
    public ?string $description;
    public int $eventMonth;
    public int $eventDay;
    public bool $isRecurring;
    public int $createdBy;
    public bool $isActive;
    public string $createdAt;
    public string $updatedAt;
}
