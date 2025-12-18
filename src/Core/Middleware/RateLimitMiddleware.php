<?php
/**
 * RateLimitMiddleware - Limits requests per IP
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;

class RateLimitMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Response $response, callable $next): void
    {
        // TODO: Check request count per IP
    }
}
