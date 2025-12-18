<?php
/**
 * AuthService - Business logic for authentication
 */

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use App\Core\Session;
use App\Utils\PasswordHasher;
use App\Validators\UserValidator;

class AuthService
{
    private UserRepository $userRepository;
    private Session $session;
    private UserValidator $validator;

    public function __construct(
        UserRepository $userRepository,
        Session $session,
        UserValidator $validator
    ) {
        $this->userRepository = $userRepository;
        $this->session = $session;
        $this->validator = $validator;
    }

    /**
     * Register new user
     * Returns array with success status and errors/userId
     */
    public function register(array $data): array
    {
        // Validate input
        $errors = $this->validator->validate($data);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Check if username already exists
        if ($this->userRepository->usernameExists($data['username'])) {
            return ['success' => false, 'errors' => ['username' => 'Username already taken']];
        }

        // Check if email already exists
        if ($this->userRepository->emailExists($data['email'])) {
            return ['success' => false, 'errors' => ['email' => 'Email already registered']];
        }

        // Hash password
        $passwordHash = PasswordHasher::hash($data['password']);

        // Create user
        try {
            $userId = $this->userRepository->create([
                'username' => $data['username'],
                'display_name' => $data['display_name'],
                'email' => $data['email'],
                'password_hash' => $passwordHash,
                'role' => 'user',
                'is_active' => 1,
            ]);

            return ['success' => true, 'userId' => $userId];
        } catch (\Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Registration failed']];
        }
    }

    /**
     * Login user with username and password
     * Returns array with success status and user data or error
     */
    public function login(string $username, string $password): array
    {
        // Validate inputs
        if (empty($username) || empty($password)) {
            return ['success' => false, 'error' => 'Invalid credentials'];
        }

        // Find user by username
        $user = $this->userRepository->findByUsername($username);

        if (!$user) {
            // Generic error message to prevent username enumeration
            return ['success' => false, 'error' => 'Invalid credentials'];
        }

        // Check if user is active
        if (!$user['is_active']) {
            return ['success' => false, 'error' => 'Account is disabled'];
        }

        // Verify password
        if (!PasswordHasher::verify($password, $user['password_hash'])) {
            return ['success' => false, 'error' => 'Invalid credentials'];
        }

        // Check if password needs rehash (algorithm improved)
        if (PasswordHasher::needsRehash($user['password_hash'])) {
            $newHash = PasswordHasher::hash($password);
            $this->userRepository->update($user['id'], ['password_hash' => $newHash]);
        }

        // Create session
        $this->createUserSession($user);

        // Return user data (without sensitive info)
        return [
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'display_name' => $user['display_name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ]
        ];
    }

    /**
     * Logout current user
     */
    public function logout(): void
    {
        $this->session->destroy();
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated(): bool
    {
        return $this->session->has('user_id');
    }

    /**
     * Get current authenticated user ID
     */
    public function getCurrentUserId(): ?int
    {
        return $this->session->get('user_id');
    }

    /**
     * Get current authenticated user data
     */
    public function getCurrentUser(): ?array
    {
        $userId = $this->getCurrentUserId();

        if (!$userId) {
            return null;
        }

        $user = $this->userRepository->find($userId);

        if (!$user) {
            // Session exists but user was deleted
            $this->logout();
            return null;
        }

        // Return without password hash
        unset($user['password_hash']);
        return $user;
    }

    /**
     * Create user session after successful login
     */
    private function createUserSession(array $user): void
    {
        // Regenerate session ID to prevent session fixation
        $this->session->regenerate();

        // Store user data in session
        $this->session->set('user_id', $user['id']);
        $this->session->set('username', $user['username']);
        $this->session->set('role', $user['role']);
        $this->session->set('authenticated_at', time());
    }

    /**
     * Require authentication (throw exception if not authenticated)
     */
    public function requireAuth(): void
    {
        if (!$this->isAuthenticated()) {
            throw new \Exception('Authentication required');
        }
    }

    /**
     * Check if current user has role
     */
    public function hasRole(string $role): bool
    {
        return $this->session->get('role') === $role;
    }
}
