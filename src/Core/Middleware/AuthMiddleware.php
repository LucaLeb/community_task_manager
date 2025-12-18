<?php
/**
 * AuthMiddleware - Verifies user authentication
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware implements MiddlewareInterface
{
    private Session $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    /**
     * Check if user is authenticated, redirect to login if not
     */
    public function handle(Request $request, Response $response, callable $next): void
    {
        // Start session if not started
        $this->session->start();

        // Check if user is authenticated
        if (!$this->session->has('user_id')) {
            // Not authenticated - save intended URL and redirect to login
            $this->session->set('intended_url', $request->uri());

            if ($request->expectsJson()) {
                $response->setStatusCode(401)->json(['error' => 'Unauthorized']);
                return;
            }

            $this->session->flash('error', 'Please log in to continue');
            $response->redirect('/login');
            return;
        }

        // User is authenticated - continue to next middleware/controller
        $next();
    }
}
