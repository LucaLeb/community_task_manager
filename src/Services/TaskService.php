<?php
/**
 * TaskService - Business logic for task management
 */

declare(strict_types=1);

namespace App\Services;

use App\Repositories\TaskRepository;
use App\Repositories\UserRepository;
use App\Validators\TaskValidator;
use App\DTOs\CreateTaskDTO;
use App\DTOs\CompleteTaskDTO;

class TaskService
{
    private TaskRepository $taskRepository;
    private UserRepository $userRepository;
    private TaskValidator $validator;
    private NotificationService $notificationService;

    public function __construct(
        TaskRepository $taskRepository,
        UserRepository $userRepository,
        TaskValidator $validator,
        NotificationService $notificationService
    ) {
        $this->taskRepository = $taskRepository;
        $this->userRepository = $userRepository;
        $this->validator = $validator;
        $this->notificationService = $notificationService;
    }

    /**
     * Get all tasks for a user (assigned to them)
     */
    public function getTasksForUser(int $userId, ?string $status = null): array
    {
        return $this->taskRepository->findByAssignedUser($userId, $status);
    }

    /**
     * Get tasks created by user
     */
    public function getTasksCreatedByUser(int $userId): array
    {
        return $this->taskRepository->findByCreator($userId);
    }

    /**
     * Get task by ID
     */
    public function getTaskById(int $taskId): ?array
    {
        return $this->taskRepository->find($taskId);
    }

    /**
     * Create a new task
     */
    public function createTask(array $data, int $creatorId): array
    {
        // Validate input data
        $errors = $this->validator->validate($data);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Verify assigned user exists
        $assignedUser = $this->userRepository->find((int)$data['assigned_to']);
        if (!$assignedUser) {
            return ['success' => false, 'errors' => ['assigned_to' => 'El usuario asignado no existe']];
        }

        // Check if user is active
        if (!$assignedUser['is_active']) {
            return ['success' => false, 'errors' => ['assigned_to' => 'El usuario asignado no está activo']];
        }

        // Create DTO
        $dto = CreateTaskDTO::fromArray($data, $creatorId);

        // Create task
        try {
            $taskId = $this->taskRepository->create($dto->toArray());

            // Generate notification for assigned user (async via worker)
            $creator = $this->userRepository->find($creatorId);
            $this->notificationService->generateTaskAssignedNotification(
                $taskId,
                $dto->assignedTo,
                $dto->title,
                $creator['display_name'] ?? 'Usuario'
            );

            return [
                'success' => true,
                'taskId' => $taskId,
                'message' => 'Tarea creada exitosamente'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'errors' => ['general' => 'Error al crear la tarea']
            ];
        }
    }

    /**
     * Complete a task
     */
    public function completeTask(int $taskId, array $completionData, int $userId): array
    {
        // Validate completion data
        $errors = $this->validator->validateCompletion($completionData);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check if task exists
        $task = $this->taskRepository->find($taskId);
        if (!$task) {
            return ['success' => false, 'error' => 'La tarea no existe'];
        }

        // Check if task is already completed
        if ($task['status'] === 'completed') {
            return ['success' => false, 'error' => 'La tarea ya fue completada'];
        }

        // Check if user is assigned to the task (only assigned user can complete)
        if ((int)$task['assigned_to'] !== $userId) {
            return ['success' => false, 'error' => 'Solo el usuario asignado puede completar esta tarea'];
        }

        // Create DTO
        $dto = CompleteTaskDTO::fromArray($completionData, $taskId);

        // Mark as completed
        try {
            $success = $this->taskRepository->markAsCompleted(
                $dto->taskId,
                $dto->observations,
                $dto->amountSpent
            );

            if ($success) {
                // Generate notification for task creator (async via worker)
                $completedBy = $this->userRepository->find($userId);
                $this->notificationService->generateTaskCompletedNotification(
                    $taskId,
                    (int)$task['created_by'],
                    $task['title'],
                    $completedBy['display_name'] ?? 'Usuario'
                );

                return [
                    'success' => true,
                    'message' => 'Tarea completada exitosamente'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'No se pudo completar la tarea. Puede que ya esté completada.'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Error al completar la tarea'
            ];
        }
    }

    /**
     * Get task statistics for user
     */
    public function getStatsByUser(int $userId): array
    {
        return $this->taskRepository->getStatsByUser($userId);
    }

    /**
     * Check if user can complete a task
     */
    public function canUserCompleteTask(int $taskId, int $userId): bool
    {
        return $this->taskRepository->canCompleteTask($taskId, $userId);
    }
}
