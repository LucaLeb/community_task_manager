<?php
/**
 * DeviceApiController - API device management endpoints
 * Handles FCM token registration/unregistration for push notifications
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\UserRepository;

class DeviceApiController
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * POST /api/devices/register
     * Register or update FCM token for authenticated user
     */
    public function register(Request $request, Response $response): void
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

        $fcmToken = $request->input('fcm_token', '');

        if (empty($fcmToken)) {
            $response->setStatusCode(400)->json([
                'success' => false,
                'error' => 'Missing FCM token',
                'message' => 'fcm_token is required'
            ]);
            return;
        }

        // Basic validation: FCM tokens are typically 152+ characters
        if (strlen($fcmToken) < 100) {
            $response->setStatusCode(400)->json([
                'success' => false,
                'error' => 'Invalid FCM token',
                'message' => 'FCM token appears to be invalid'
            ]);
            return;
        }

        // Update or insert FCM token
        $success = $this->userRepository->updateFcmToken($userId, $fcmToken);

        if (!$success) {
            $response->setStatusCode(500)->json([
                'success' => false,
                'error' => 'Registration failed',
                'message' => 'Could not register device token'
            ]);
            return;
        }

        $response->json([
            'success' => true,
            'message' => 'Device registered successfully',
            'data' => [
                'fcm_token_registered' => true
            ]
        ]);
    }

    /**
     * POST /api/devices/unregister
     * Remove FCM token for authenticated user
     */
    public function unregister(Request $request, Response $response): void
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

        // Remove FCM token (set to NULL)
        $success = $this->userRepository->updateFcmToken($userId, null);

        if (!$success) {
            $response->setStatusCode(500)->json([
                'success' => false,
                'error' => 'Unregistration failed',
                'message' => 'Could not unregister device'
            ]);
            return;
        }

        $response->json([
            'success' => true,
            'message' => 'Device unregistered successfully'
        ]);
    }
}
