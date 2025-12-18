<?php
/**
 * Request - HTTP request wrapper (only entry point for $_GET, $_POST, etc.)
 */

declare(strict_types=1);

namespace App\Core;

class Request
{
    private array $query;
    private array $data;
    private array $server;
    private array $cookies;
    private array $files;
    private array $routeParams = [];
    private ?array $authenticatedUser = null;

    public function __construct()
    {
        $this->query = $_GET;
        $this->data = $_POST;
        $this->server = $_SERVER;
        $this->cookies = $_COOKIE;
        $this->files = $_FILES;

        // Parse JSON body if present
        if ($this->isJson()) {
            $json = file_get_contents('php://input');
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $this->data = $decoded;
            }
        }
    }

    /**
     * Get HTTP method
     */
    public function method(): string
    {
        // Support _method override for PUT/DELETE via POST
        if ($this->input('_method')) {
            return strtoupper($this->input('_method'));
        }

        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Get request path (without query string)
     */
    public function path(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';

        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        return $uri;
    }

    /**
     * Get full URI with query string
     */
    public function uri(): string
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }

    /**
     * Get input value (from POST/JSON or GET)
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $this->query[$key] ?? $default;
    }

    /**
     * Get query parameter (GET only)
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * Get POST data
     */
    public function post(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * Get all input data
     */
    public function all(): array
    {
        return array_merge($this->query, $this->data);
    }

    /**
     * Get route parameter (set by router)
     */
    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    /**
     * Set route parameter (used by router)
     */
    public function setRouteParam(string $key, mixed $value): void
    {
        $this->routeParams[$key] = $value;
    }

    /**
     * Check if request expects JSON response
     */
    public function expectsJson(): bool
    {
        $accept = $this->header('Accept', '');

        return str_contains($accept, 'application/json')
            || str_contains($accept, '/json')
            || $this->isJson();
    }

    /**
     * Check if request content is JSON
     */
    public function isJson(): bool
    {
        $contentType = $this->header('Content-Type', '');
        return str_contains($contentType, 'application/json');
    }

    /**
     * Get request header
     */
    public function header(string $name, mixed $default = null): mixed
    {
        // Convert Header-Name to HTTP_HEADER_NAME
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        // Special cases
        if ($name === 'Content-Type') {
            return $this->server['CONTENT_TYPE'] ?? $default;
        }

        if ($name === 'Content-Length') {
            return $this->server['CONTENT_LENGTH'] ?? $default;
        }

        return $this->server[$key] ?? $default;
    }

    /**
     * Get client IP address
     */
    public function ip(): string
    {
        return $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Get user agent
     */
    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * Check if request is HTTPS
     */
    public function isSecure(): bool
    {
        return !empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off';
    }

    /**
     * Check if request is AJAX
     */
    public function isAjax(): bool
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest';
    }

    /**
     * Get uploaded file
     */
    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    /**
     * Check if input key exists
     */
    public function has(string $key): bool
    {
        return isset($this->data[$key]) || isset($this->query[$key]);
    }

    /**
     * Set authenticated user (for JWT middleware)
     */
    public function setAuthenticatedUser(array $user): void
    {
        $this->authenticatedUser = $user;
    }

    /**
     * Get authenticated user
     */
    public function user(): ?array
    {
        return $this->authenticatedUser;
    }

    /**
     * Get authenticated user ID
     */
    public function userId(): ?int
    {
        return $this->authenticatedUser['user_id'] ?? null;
    }
}
