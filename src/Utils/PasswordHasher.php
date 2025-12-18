<?php
/**
 * PasswordHasher - Handles password hashing/verification
 */

declare(strict_types=1);

namespace App\Utils;

class PasswordHasher
{
    private const COST = 12;

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => self::COST]);
    }

    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => self::COST]);
    }
}
