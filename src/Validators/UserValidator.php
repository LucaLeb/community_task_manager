<?php
/**
 * UserValidator - Validates user data
 */

declare(strict_types=1);

namespace App\Validators;

class UserValidator implements ValidatorInterface
{
    /**
     * Validate user registration data
     */
    public function validate(array $data): array
    {
        $errors = [];

        // Username validation
        if (empty($data['username'])) {
            $errors['username'] = 'Username is required';
        } elseif (strlen($data['username']) < 3) {
            $errors['username'] = 'Username must be at least 3 characters';
        } elseif (strlen($data['username']) > 50) {
            $errors['username'] = 'Username must not exceed 50 characters';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $errors['username'] = 'Username can only contain letters, numbers and underscores';
        }

        // Display name validation
        if (empty($data['display_name'])) {
            $errors['display_name'] = 'Display name is required';
        } elseif (strlen($data['display_name']) > 100) {
            $errors['display_name'] = 'Display name must not exceed 100 characters';
        }

        // Email validation
        if (empty($data['email'])) {
            $errors['email'] = 'Email is required';
        } elseif (!$this->validateEmail($data['email'])) {
            $errors['email'] = 'Invalid email format';
        }

        // Password validation
        if (empty($data['password'])) {
            $errors['password'] = 'Password is required';
        } elseif (!$this->validatePassword($data['password'])) {
            $errors['password'] = 'Password must be at least 8 characters and contain letters and numbers';
        }

        // Password confirmation (if provided)
        if (isset($data['password_confirmation'])) {
            if ($data['password'] !== $data['password_confirmation']) {
                $errors['password_confirmation'] = 'Passwords do not match';
            }
        }

        return $errors;
    }

    /**
     * Validate email format
     */
    public function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate password strength
     */
    public function validatePassword(string $password): bool
    {
        // Minimum 8 characters, at least one letter and one number
        if (strlen($password) < 8) {
            return false;
        }

        // Must contain at least one letter
        if (!preg_match('/[a-zA-Z]/', $password)) {
            return false;
        }

        // Must contain at least one number
        if (!preg_match('/[0-9]/', $password)) {
            return false;
        }

        return true;
    }
}
