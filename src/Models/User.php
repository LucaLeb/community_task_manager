<?php
/**
 * User - Domain entity for users
 */

declare(strict_types=1);

namespace App\Models;

class User
{
    public int $id;
    public string $username;
    public string $displayName;
    public string $email;
    public string $passwordHash;
    public string $role;
    public bool $isActive;
    public string $createdAt;
    public string $updatedAt;
}
