<?php
/**
 * JwtMiddleware - Validates JWT tokens for API routes
 * Separate from web session authentication
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Auth\JwtService;

class JwtMiddleware implements MiddlewareInterface
{
    private JwtService $jwtService;

    public function __construct(JwtService $jwtService)
    {
        $this->jwtService = $jwtService;
    }

    /**
     * Handle JWT authentication for API routes
     */
    public function handle(Request $request, Response $response, callable $next): void
    {
        // Extract token from Authorization header
        $authHeader = $request->header('Authorization');

        if (empty($authHeader)) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Missing authorization header',
                'message' => 'Authentication required'
            ]);
            return;
        }

        // Extract Bearer token
        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Invalid authorization format',
                'message' => 'Use: Authorization: Bearer {token}'
            ]);
            return;
        }

        $token = $matches[1];

        // Validate token
        $payload = $this->jwtService->validate($token);

        if ($payload === null) {
            $response->setStatusCode(401)->json([
                'success' => false,
                'error' => 'Invalid or expired token',
                'message' => 'Please login again'
            ]);
            return;
        }

        // Store user info in request for controllers
        $request->setAuthenticatedUser([
            'user_id' => $payload['user_id'] ?? null,
            'username' => $payload['username'] ?? null,
            'email' => $payload['email'] ?? null,
            'role' => $payload['role'] ?? null,
        ]);

        // Continue to next middleware/controller
        $next();
    }
}
