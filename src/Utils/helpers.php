<?php
/**
 * Helper functions for views
 */

use App\Core\Session;
use App\Utils\Sanitizer;

if (!function_exists('csrf_token')) {
    /**
     * Get CSRF token for forms
     */
    function csrf_token(): string
    {
        static $session = null;

        if ($session === null) {
            $session = new Session();
            $session->start();
        }

        if (!$session->has('csrf_token')) {
            $session->set('csrf_token', bin2hex(random_bytes(32)));
        }

        return $session->get('csrf_token');
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Generate hidden CSRF token field
     */
    function csrf_field(): string
    {
        $token = csrf_token();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('escape')) {
    /**
     * Escape HTML output
     */
    function escape(?string $value): string
    {
        return Sanitizer::html($value ?? '');
    }
}

if (!function_exists('old')) {
    /**
     * Get old input value (from flash)
     */
    function old(string $key, string $default = ''): string
    {
        static $session = null;

        if ($session === null) {
            $session = new Session();
            $session->start();
        }

        $oldData = $session->get('_flash_old', []);
        return $oldData[$key] ?? $default;
    }
}
