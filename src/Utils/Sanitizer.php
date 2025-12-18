<?php
/**
 * Sanitizer - Sanitizes and escapes data
 */

declare(strict_types=1);

namespace App\Utils;

class Sanitizer
{
    public static function html(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    public static function string(string $text): string
    {
        // TODO: Remove HTML tags, trim
        return '';
    }

    public static function email(string $email): string
    {
        return filter_var($email, FILTER_SANITIZE_EMAIL);
    }
}
