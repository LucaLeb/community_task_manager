<?php
/**
 * CsrfMiddleware - Validates CSRF tokens
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class CsrfMiddleware implements MiddlewareInterface
{
    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    /**
     * Validate CSRF token on POST/PUT/DELETE requests
     */
    public function handle(Request $request, Response $response, callable $next): void
    {
        // Start session
        $this->session->start();

        // Generate token if not exists
        if (!$this->session->has('csrf_token')) {
            $this->session->set('csrf_token', $this->generateToken());
        }

        // Only validate on state-changing methods
        $method = $request->method();
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            // Get token from request
            $token = $request->input('csrf_token', '');

            // Validate token
            if (!$this->validateToken($token)) {
                if ($request->expectsJson()) {
                    $response->setStatusCode(403)->json(['error' => 'CSRF token validation failed']);
                    return;
                }

                $this->session->flash('error', 'Security validation failed. Please try again.');
                $response->redirect($request->header('Referer', '/'));
                return;
            }

            // Token is valid - regenerate for next request (one-time use)
            $this->session->set('csrf_token', $this->generateToken());
        }

        // Continue to next middleware/controller
        $next();
    }

    /**
     * Generate new CSRF token
     */
    private function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate CSRF token
     */
    private function validateToken(string $token): bool
    {
        $sessionToken = $this->session->get('csrf_token');

        if (empty($sessionToken) || empty($token)) {
            return false;
        }

        // Use hash_equals to prevent timing attacks
        return hash_equals($sessionToken, $token);
    }

    /**
     * Get current CSRF token (for use in views)
     */
    public function getToken(): string
    {
        $this->session->start();

        if (!$this->session->has('csrf_token')) {
            $this->session->set('csrf_token', $this->generateToken());
        }

        return $this->session->get('csrf_token');
    }
}
