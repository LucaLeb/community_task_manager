<?php
/**
 * JsonMiddleware - Handles JSON request/response
 */

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;

class JsonMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Response $response, callable $next): void
    {
        // TODO: Parse JSON body, set JSON headers
    }
}
