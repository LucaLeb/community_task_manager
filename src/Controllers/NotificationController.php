<?php
/**
 * NotificationController - Handles notification viewing and marking as read
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

class NotificationController
{
    public function index(Request $request, Response $response): void
    {
        // TODO: List user notifications
    }

    public function markAsRead(Request $request, Response $response): void
    {
        // TODO: Mark notification as read
    }
}
