<?php
/**
 * Session - Secure session management
 */

declare(strict_types=1);

namespace App\Core;

class Session
{
    private bool $started = false;

    /**
     * Start session with secure flags
     */
    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Secure session configuration
        $config = require __DIR__ . '/../../config/app.php';

        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_samesite', $config['session']['samesite']);

        if ($config['session']['secure']) {
            ini_set('session.cookie_secure', '1');
        }

        session_name('TMCSESSID'); // Task Manager Comunitario Session ID

        if (!session_start()) {
            throw new \Exception("Failed to start session");
        }

        $this->started = true;

        // Validate session integrity
        if (!$this->validate()) {
            $this->destroy();
            session_start();
        }
    }

    /**
     * Set session value
     */
    public function set(string $key, mixed $value): void
    {
        $this->ensureStarted();
        $_SESSION[$key] = $value;
    }

    /**
     * Get session value
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $this->ensureStarted();
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Check if key exists
     */
    public function has(string $key): bool
    {
        $this->ensureStarted();
        return isset($_SESSION[$key]);
    }

    /**
     * Remove session key
     */
    public function remove(string $key): void
    {
        $this->ensureStarted();
        unset($_SESSION[$key]);
    }

    /**
     * Destroy session completely
     */
    public function destroy(): void
    {
        $this->ensureStarted();

        $_SESSION = [];

        // Delete session cookie
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        $this->started = false;
    }

    /**
     * Regenerate session ID (after login to prevent fixation)
     */
    public function regenerate(): void
    {
        $this->ensureStarted();
        session_regenerate_id(true);
    }

    /**
     * Flash data (set value that will be removed on next request)
     */
    public function flash(string $key, mixed $value): void
    {
        $this->set("_flash_{$key}", $value);
    }

    /**
     * Get flash data and remove it
     */
    public function getFlash(string $key, mixed $default = null): mixed
    {
        $value = $this->get("_flash_{$key}", $default);
        $this->remove("_flash_{$key}");
        return $value;
    }

    /**
     * Check if session has flash message
     */
    public function hasFlash(string $key): bool
    {
        return $this->has("_flash_{$key}");
    }

    /**
     * Validate session integrity (prevent hijacking)
     */
    private function validate(): bool
    {
        // Check if session has fingerprint
        if (!isset($_SESSION['_fingerprint'])) {
            // Create fingerprint on first access
            $_SESSION['_fingerprint'] = $this->generateFingerprint();
            return true;
        }

        // Validate fingerprint matches
        return $_SESSION['_fingerprint'] === $this->generateFingerprint();
    }

    /**
     * Generate session fingerprint
     */
    private function generateFingerprint(): string
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';

        return hash('sha256', $userAgent . $acceptLanguage);
    }

    /**
     * Ensure session is started
     */
    private function ensureStarted(): void
    {
        if (!$this->started && session_status() !== PHP_SESSION_ACTIVE) {
            $this->start();
        }
    }

    /**
     * Get all session data (for debugging)
     */
    public function all(): array
    {
        $this->ensureStarted();
        return $_SESSION;
    }
}
