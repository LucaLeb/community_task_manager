<?php
/**
 * Task - Domain entity for tasks
 */

declare(strict_types=1);

namespace App\Models;

class Task
{
    public int $id;
    public string $title;
    public ?string $description;
    public int $createdBy;
    public int $assignedTo;
    public string $status;
    public ?string $completedAt;
    public ?string $observations;
    public ?float $amountSpent;
    public string $createdAt;
    public string $updatedAt;

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
