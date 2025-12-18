<?php
/**
 * UserApiController - API user endpoints
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\UserService;

class UserApiController
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * GET /api/me
     * Get current authenticated user info
     */
    public function me(Request $request, Response $response): void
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

        $user = $this->userService->getUserById($userId);

        if (!$user) {
            $response->setStatusCode(404)->json([
                'success' => false,
                'error' => 'User not found',
                'message' => 'User account not found'
            ]);
            return;
        }

        // Remove sensitive data
        unset($user['password_hash']);

        $response->json([
            'success' => true,
            'data' => [
                'user' => $user
            ]
        ]);
    }
}
