<?php
/**
 * Response - HTTP response wrapper
 */

declare(strict_types=1);

namespace App\Core;

class Response
{
    private int $statusCode = 200;
    private array $headers = [];
    private bool $sent = false;

    /**
     * Send JSON response
     */
    public function json(array $data, int $statusCode = 200): void
    {
        $this->statusCode = $statusCode;
        $this->setHeader('Content-Type', 'application/json; charset=utf-8');

        $this->send(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Render HTML view
     */
    public function view(string $view, array $data = []): void
    {
        $this->setHeader('Content-Type', 'text/html; charset=utf-8');

        // Extract variables for view
        extract($data, EXTR_SKIP);

        // Build view path
        $viewPath = $this->resolveViewPath($view);

        if (!file_exists($viewPath)) {
            throw new \Exception("View not found: {$view}");
        }

        // Start output buffering
        ob_start();

        // Include view file
        require $viewPath;

        // Get buffered content
        $content = ob_get_clean();

        $this->send($content);
    }

    /**
     * Send redirect response
     */
    public function redirect(string $url, int $statusCode = 302): void
    {
        $this->statusCode = $statusCode;
        $this->setHeader('Location', $url);
        $this->send('');
    }

    /**
     * Send raw content
     */
    public function send(string $content): void
    {
        if ($this->sent) {
            return;
        }

        // Send status code
        http_response_code($this->statusCode);

        // Send headers
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }

        // Send content
        echo $content;

        $this->sent = true;
    }

    /**
     * Set HTTP status code
     */
    public function setStatusCode(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }

    /**
     * Set response header
     */
    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Get current status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Check if response has been sent
     */
    public function isSent(): bool
    {
        return $this->sent;
    }

    /**
     * Resolve view file path
     */
    private function resolveViewPath(string $view): string
    {
        // Convert dot notation to path (tasks.index -> tasks/index.php)
        $path = str_replace('.', '/', $view);

        return __DIR__ . '/../../src/Views/' . $path . '.php';
    }

    /**
     * Send error response
     */
    public function error(string $message, int $statusCode = 400): void
    {
        $this->json([
            'error' => true,
            'message' => $message,
        ], $statusCode);
    }

    /**
     * Send success response
     */
    public function success(array $data = [], string $message = 'Success'): void
    {
        $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }
}
