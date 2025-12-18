<?php
/**
 * TaskController - Handles task operations (CRUD, assign, complete)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\TaskService;
use App\Services\UserService;

class TaskController
{
    private TaskService $taskService;
    private UserService $userService;
    private Session $session;

    public function __construct(
        TaskService $taskService,
        UserService $userService,
        Session $session
    ) {
        $this->taskService = $taskService;
        $this->userService = $userService;
        $this->session = $session;
    }

    /**
     * List tasks for current user
     */
    public function index(Request $request, Response $response): void
    {
        $userId = $this->session->get('user_id');

        // Get tasks assigned to user
        $tasks = $this->taskService->getTasksForUser($userId);

        // Get statistics
        $stats = $this->taskService->getStatsByUser($userId);

        // Get flash messages
        $success = $this->session->getFlash('success');
        $error = $this->session->getFlash('error');

        $response->view('tasks.index', [
            'tasks' => $tasks,
            'stats' => $stats,
            'success' => $success,
            'error' => $error,
        ]);
    }

    /**
     * Show form to create new task
     */
    public function create(Request $request, Response $response): void
    {
        // Get all active users for assignment
        $users = $this->userService->getAllActiveUsers();

        // Get flash messages
        $errors = $this->session->getFlash('errors', []);
        $old = $this->session->getFlash('old', []);

        $response->view('tasks.create', [
            'users' => $users,
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    /**
     * Store new task
     */
    public function store(Request $request, Response $response): void
    {
        $userId = $this->session->get('user_id');

        // Get form data
        $data = [
            'title' => $request->input('title', ''),
            'description' => $request->input('description', ''),
            'assigned_to' => $request->input('assigned_to', ''),
        ];

        // Create task
        $result = $this->taskService->createTask($data, $userId);

        if ($result['success']) {
            $this->session->flash('success', $result['message']);
            $response->redirect('/tasks');
        } else {
            $this->session->flash('errors', $result['errors'] ?? []);
            $this->session->flash('old', $data);
            $response->redirect('/tasks/create');
        }
    }

    /**
     * Mark task as completed
     */
    public function complete(Request $request, Response $response): void
    {
        $userId = $this->session->get('user_id');
        $taskId = (int)$request->input('task_id', 0);

        // Get completion data
        $completionData = [
            'observations' => $request->input('observations', ''),
            'amount_spent' => $request->input('amount_spent', ''),
        ];

        // Complete task
        $result = $this->taskService->completeTask($taskId, $completionData, $userId);

        if ($result['success']) {
            $this->session->flash('success', $result['message']);
        } else {
            $this->session->flash('error', $result['error'] ?? 'Error al completar la tarea');
        }

        $response->redirect('/tasks');
    }

    /**
     * Show task details (optional - for future use)
     */
    public function show(Request $request, Response $response): void
    {
        $taskId = (int)$request->param('id', 0);
        $task = $this->taskService->getTaskById($taskId);

        if (!$task) {
            $this->session->flash('error', 'Tarea no encontrada');
            $response->redirect('/tasks');
            return;
        }

        $response->view('tasks.show', ['task' => $task]);
    }

    /**
     * Placeholder for assign action (not used - assignment during creation)
     */
    public function assign(Request $request, Response $response): void
    {
        // Not implemented - assignment happens during task creation
        $response->redirect('/tasks');
    }
}
