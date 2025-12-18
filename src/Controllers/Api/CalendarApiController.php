<?php
/**
 * CalendarApiController - API calendar endpoints
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\CalendarService;

class CalendarApiController
{
    private CalendarService $calendarService;

    public function __construct(CalendarService $calendarService)
    {
        $this->calendarService = $calendarService;
    }

    /**
     * GET /api/calendar
     * Get calendar events visible to authenticated user (read-only)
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

        // Get events (global + personal)
        $events = $this->calendarService->getAllActiveEvents($userId);

        $response->json([
            'success' => true,
            'data' => [
                'events' => $events
            ]
        ]);
    }
}
