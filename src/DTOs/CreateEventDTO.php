<?php
/**
 * CreateEventDTO - Data transfer object for calendar event creation
 */

declare(strict_types=1);

namespace App\DTOs;

class CreateEventDTO
{
    public string $title;
    public string $description;
    public int $eventMonth;
    public int $eventDay;
    public bool $isGlobal;

    public function __construct(
        string $title,
        string $description,
        int $eventMonth,
        int $eventDay,
        bool $isGlobal
    ) {
        $this->title = $title;
        $this->description = $description;
        $this->eventMonth = $eventMonth;
        $this->eventDay = $eventDay;
        $this->isGlobal = $isGlobal;
    }

    /**
     * Create DTO from array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            trim($data['title'] ?? ''),
            trim($data['description'] ?? ''),
            (int)($data['event_month'] ?? 0),
            (int)($data['event_day'] ?? 0),
            !empty($data['is_global'])
        );
    }

    /**
     * Convert to array for repository
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'event_month' => $this->eventMonth,
            'event_day' => $this->eventDay,
            'is_global' => $this->isGlobal,
        ];
    }
}
