<?php
/**
 * TaskApiController - API task endpoints
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\TaskService;

class TaskApiController
{
    private TaskService $taskService;

    public function __construct(TaskService $taskService)
    {
        $this->taskService = $taskService;
    }

    /**
     * GET /api/tasks
     * Get tasks assigned to authenticated user
     */
    public function index(Request $request, Response $response): void
    {
        $userId = $request->userId();

        if (!$userId) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'User not authenticated'
            ]);
            return;
        }

        // Get status filter if provided
        $status = $request->get('status'); // 'pending', 'completed', or null for all

        // Get tasks
        $tasks = $this->taskService->getTasksForUser($userId, $status);
        $stats = $this->taskService->getStatsByUser($userId);

        $response->json([
            'success' => true,
            'data' => [
                'tasks' => $tasks,
                'stats' => $stats
            ]
        ]);
    }

    /**
     * POST /api/tasks/{id}/complete
     * Mark task as completed
     */
    public function complete(Request $request, Response $response): void
    {
        $userId = $request->userId();

        if (!$userId) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'User not authenticated'
            ]);
            return;
        }

        $taskId = (int)$request->param('id', 0);

        if ($taskId <= 0) {
            $response->setStatusCode(400)->json([
                'success' => false,
                'error' => 'Invalid task ID',
                'message' => 'Task ID is required'
            ]);
            return;
        }

        // Get completion data
        $completionData = [
            'observations' => $request->input('observations', ''),
            'amount_spent' => $request->input('amount_spent', ''),
        ];

        // Complete task (reuse existing service logic)
        $result = $this->taskService->completeTask($taskId, $completionData, $userId);

        if (!$result['success']) {
            $statusCode = isset($result['errors']) ? 400 : 422;
            $response->setStatusCode($statusCode)->json([
                'success' => false,
                'error' => $result['error'] ?? 'Could not complete task',
                'errors' => $result['errors'] ?? []
            ]);
            return;
        }

        $response->json([
            'success' => true,
            'message' => $result['message']
        ]);
    }
}
