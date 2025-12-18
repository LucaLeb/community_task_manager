<?php
/**
 * CreateTaskDTO - Data transfer object for task creation
 */

declare(strict_types=1);

namespace App\DTOs;

class CreateTaskDTO
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
        public readonly int $createdBy,
        public readonly int $assignedTo
    ) {}

    public static function fromArray(array $data, int $createdBy): self
    {
        return new self(
            trim($data['title'] ?? ''),
            !empty($data['description']) ? trim($data['description']) : null,
            $createdBy,
            (int)($data['assigned_to'] ?? 0)
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'created_by' => $this->createdBy,
            'assigned_to' => $this->assignedTo,
        ];
    }
}
