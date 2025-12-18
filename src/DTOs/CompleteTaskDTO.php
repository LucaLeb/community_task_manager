<?php
/**
 * CompleteTaskDTO - Data transfer object for task completion
 */

declare(strict_types=1);

namespace App\DTOs;

class CompleteTaskDTO
{
    public function __construct(
        public readonly int $taskId,
        public readonly string $observations,
        public readonly ?float $amountSpent
    ) {}

    public static function fromArray(array $data, int $taskId): self
    {
        $amountSpent = null;
        if (!empty($data['amount_spent'])) {
            $amountSpent = (float)$data['amount_spent'];
        }

        return new self(
            $taskId,
            trim($data['observations'] ?? ''),
            $amountSpent
        );
    }

    public function toArray(): array
    {
        return [
            'task_id' => $this->taskId,
            'observations' => $this->observations,
            'amount_spent' => $this->amountSpent,
        ];
    }
}
