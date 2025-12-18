<?php
/**
 * CalendarController - Handles calendar events (CRUD)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\CalendarService;

class CalendarController
{
    private CalendarService $calendarService;
    private Session $session;

    public function __construct(
        CalendarService $calendarService,
        Session $session
    ) {
        $this->calendarService = $calendarService;
        $this->session = $session;
    }

    /**
     * List all events visible to user
     */
    public function index(Request $request, Response $response): void
    {
        $userId = $this->session->get('user_id');

        // Get events visible to user (global + personal)
        $events = $this->calendarService->getAllActiveEvents($userId);

        // Get flash messages
        $success = $this->session->getFlash('success');
        $error = $this->session->getFlash('error');

        $response->view('calendar.index', [
            'events' => $events,
            'success' => $success,
            'error' => $error,
        ]);
    }

    /**
     * Show form to create new event
     */
    public function create(Request $request, Response $response): void
    {
        // Get flash messages
        $errors = $this->session->getFlash('errors', []);
        $old = $this->session->getFlash('old', []);

        $response->view('calendar.create', [
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    /**
     * Store new event
     */
    public function store(Request $request, Response $response): void
    {
        $userId = $this->session->get('user_id');

        // Get form data
        $data = [
            'title' => $request->input('title', ''),
            'description' => $request->input('description', ''),
            'event_month' => $request->input('event_month', ''),
            'event_day' => $request->input('event_day', ''),
            'is_global' => $request->input('is_global', ''),
        ];

        // Create event
        $result = $this->calendarService->createEvent($data, $userId);

        if ($result['success']) {
            $this->session->flash('success', $result['message']);
            $response->redirect('/calendar');
        } else {
            $this->session->flash('errors', $result['errors'] ?? []);
            $this->session->flash('old', $data);
            $response->redirect('/calendar/create');
        }
    }

    /**
     * Deactivate event (soft delete)
     */
    public function delete(Request $request, Response $response): void
    {
        $userId = $this->session->get('user_id');
        $eventId = (int)$request->input('event_id', 0);

        // Deactivate event
        $result = $this->calendarService->deactivateEvent($eventId, $userId);

        if ($result['success']) {
            $this->session->flash('success', $result['message']);
        } else {
            $this->session->flash('error', $result['error'] ?? 'Error al eliminar el evento');
        }

        $response->redirect('/calendar');
    }

    /**
     * Update event (not used in PASO 7)
     */
    public function update(Request $request, Response $response): void
    {
        // Not implemented in PASO 7
        $response->redirect('/calendar');
    }
}
