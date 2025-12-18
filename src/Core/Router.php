<?php
/**
 * Router - Maps HTTP requests to controllers
 */

declare(strict_types=1);

namespace App\Core;

class Router
{
    private Container $container;
    private array $routes = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    public function get(string $path, string $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, string $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, string $handler, array $middleware = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, string $handler, array $middleware = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, string $handler, array $middleware): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request, Response $response): void
    {
        $method = $request->method();
        $uri = $request->path();

        // Find matching route
        $route = $this->matchRoute($method, $uri);

        if ($route === null) {
            $response->setStatusCode(404)->json(['error' => 'Route not found']);
            return;
        }

        // Check method allowed
        if ($route['method'] !== $method) {
            $response->setStatusCode(405)->json(['error' => 'Method not allowed']);
            return;
        }

        // Execute middleware pipeline then handler
        try {
            $this->executeMiddleware(
                $route['middleware'] ?? [],
                $request,
                $response,
                function() use ($route, $request, $response) {
                    $this->executeHandler($route['handler'], $request, $response, $route['params'] ?? []);
                }
            );
        } catch (\Exception $e) {
            if ($response->isSent()) {
                return;
            }

            $response->setStatusCode(500)->json([
                'error' => 'Internal server error',
                'message' => $e->getMessage()
            ]);
        }
    }

    private function matchRoute(string $method, string $uri): ?array
    {
        foreach ($this->routes as $route) {
            // Convert route pattern to regex
            $pattern = $this->routeToRegex($route['path']);

            if (preg_match($pattern, $uri, $matches)) {
                // Extract named parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                return [
                    'method' => $route['method'],
                    'handler' => $route['handler'],
                    'middleware' => $route['middleware'],
                    'params' => $params,
                ];
            }
        }

        return null;
    }

    private function routeToRegex(string $path): string
    {
        // Convert /tasks/{id} to regex pattern
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function executeHandler(string $handler, Request $request, Response $response, array $params): void
    {
        // Parse Controller@method
        if (!str_contains($handler, '@')) {
            throw new \Exception("Invalid handler format: {$handler}");
        }

        [$controllerName, $method] = explode('@', $handler);

        // Build full controller class name
        $controllerClass = "App\\Controllers\\{$controllerName}";

        if (!class_exists($controllerClass)) {
            throw new \Exception("Controller not found: {$controllerClass}");
        }

        // Instantiate controller via container
        $controller = $this->container->make($controllerClass);

        if (!method_exists($controller, $method)) {
            throw new \Exception("Method {$method} not found in {$controllerClass}");
        }

        // Inject params into request for easy access
        foreach ($params as $key => $value) {
            $request->setRouteParam($key, $value);
        }

        // Execute controller method
        $controller->$method($request, $response);
    }

    /**
     * Execute middleware pipeline
     */
    private function executeMiddleware(array $middlewareNames, Request $request, Response $response, callable $final): void
    {
        // Build middleware pipeline
        $pipeline = array_reduce(
            array_reverse($middlewareNames),
            function ($next, $middlewareName) use ($request, $response) {
                return function() use ($middlewareName, $request, $response, $next) {
                    $middlewareClass = $this->resolveMiddleware($middlewareName);
                    $middleware = $this->container->make($middlewareClass);
                    $middleware->handle($request, $response, $next);
                };
            },
            $final
        );

        // Execute pipeline
        $pipeline();
    }

    /**
     * Resolve middleware name to class
     */
    private function resolveMiddleware(string $name): string
    {
        $map = [
            'auth' => \App\Core\Middleware\AuthMiddleware::class,
            'csrf' => \App\Core\Middleware\CsrfMiddleware::class,
            'jwt' => \App\Core\Middleware\JwtMiddleware::class,
            'json' => \App\Core\Middleware\JsonMiddleware::class,
            'rate-limit' => \App\Core\Middleware\RateLimitMiddleware::class,
        ];

        return $map[$name] ?? $name;
    }
}
