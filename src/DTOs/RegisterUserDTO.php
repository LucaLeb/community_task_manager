<?php
/**
 * RegisterUserDTO - Data transfer object for user registration
 */

declare(strict_types=1);

namespace App\DTOs;

class RegisterUserDTO
{
    public function __construct(
        public readonly string $username,
        public readonly string $displayName,
        public readonly string $email,
        public readonly string $password
    ) {}

    public static function fromArray(array $data): self
    {
        // TODO: Validate and sanitize input
        return new self(
            $data['username'] ?? '',
            $data['display_name'] ?? '',
            $data['email'] ?? '',
            $data['password'] ?? ''
        );
    }
}
