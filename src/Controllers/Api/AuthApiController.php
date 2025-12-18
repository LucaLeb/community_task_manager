<?php
/**
 * AuthApiController - API authentication endpoints (JWT-based)
 * Separate from web authentication (session-based)
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;
use App\Core\Auth\JwtService;

class AuthApiController
{
    private AuthService $authService;
    private JwtService $jwtService;

    public function __construct(
        AuthService $authService,
        JwtService $jwtService
    ) {
        $this->authService = $authService;
        $this->jwtService = $jwtService;
    }

    /**
     * POST /api/auth/login
     * Login and return JWT token
     */
    public function login(Request $request, Response $response): void
    {
        // Get credentials
        $identifier = $request->input('email') ?? $request->input('username');
        $password = $request->input('password', '');

        if (empty($identifier) || empty($password)) {
            $response->setStatusCode(400)->json([
                'success' => false,
                'error' => 'Missing credentials',
                'message' => 'Email/username and password are required'
            ]);
            return;
        }

        // Attempt login (reuse existing AuthService logic)
        $result = $this->authService->attemptLogin($identifier, $password);

        if (!$result['success']) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Invalid credentials',
                'message' => $result['error'] ?? 'Login failed'
            ]);
            return;
        }

        $user = $result['user'];

        // Generate JWT token
        $token = $this->jwtService->generate([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'] ?? 'user',
        ]);

        $expiresAt = time() + $this->jwtService->getExpirationTime();

        // Return success response with token
        $response->json([
            'success' => true,
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => date('Y-m-d H:i:s', $expiresAt),
                'expires_in' => $this->jwtService->getExpirationTime(),
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'display_name' => $user['display_name'],
                    'role' => $user['role'] ?? 'user',
                ]
            ]
        ]);
    }

    /**
     * POST /api/auth/register
     * Register new user and return JWT token
     */
    public function register(Request $request, Response $response): void
    {
        // Get registration data
        $data = [
            'username' => $request->input('username', ''),
            'email' => $request->input('email', ''),
            'password' => $request->input('password', ''),
            'display_name' => $request->input('display_name', ''),
        ];

        // Attempt registration (reuse existing AuthService logic)
        $result = $this->authService->register($data);

        if (!$result['success']) {
            $response->setStatusCode(400)->json([
                'success' => false,
                'error' => 'Registration failed',
                'message' => $result['error'] ?? 'Could not create account',
                'errors' => $result['errors'] ?? []
            ]);
            return;
        }

        $user = $result['user'];

        // Generate JWT token
        $token = $this->jwtService->generate([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'] ?? 'user',
        ]);

        $expiresAt = time() + $this->jwtService->getExpirationTime();

        // Return success response with token
        $response->setStatusCode(201)->json([
            'success' => true,
            'message' => 'Account created successfully',
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_at' => date('Y-m-d H:i:s', $expiresAt),
                'expires_in' => $this->jwtService->getExpirationTime(),
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'display_name' => $user['display_name'],
                    'role' => $user['role'] ?? 'user',
                ]
            ]
        ]);
    }

    /**
     * POST /api/auth/logout
     * Logout (client-side token discard, no server action needed for stateless JWT)
     */
    public function logout(Request $request, Response $response): void
    {
        // With JWT, logout is handled client-side by discarding the token
        // This endpoint exists for API consistency
        $response->json([
            'success' => true,
            'message' => 'Logged out successfully. Please discard your token.'
        ]);
    }
}
