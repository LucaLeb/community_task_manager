<?php
/**
 * AuthController - Handles authentication (login, register, logout)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

class AuthController
{
    private AuthService $authService;
    private Session $session;

    public function __construct(AuthService $authService, Session $session)
    {
        $this->authService = $authService;
        $this->session = $session;
    }

    /**
     * Show login form
     */
    public function showLogin(Request $request, Response $response): void
    {
        // Redirect if already authenticated
        if ($this->authService->isAuthenticated()) {
            $response->redirect('/tasks');
            return;
        }

        $response->view('auth.login', [
            'error' => $this->session->getFlash('error'),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    /**
     * Process login
     */
    public function login(Request $request, Response $response): void
    {
        // Get credentials from request
        $username = $request->input('username', '');
        $password = $request->input('password', '');

        // Attempt login
        $result = $this->authService->login($username, $password);

        if ($result['success']) {
            // Successful login - redirect to dashboard
            $this->session->flash('success', 'Welcome back, ' . $result['user']['display_name']);
            $response->redirect('/tasks');
        } else {
            // Failed login - redirect back with error
            $this->session->flash('error', $result['error']);
            $response->redirect('/login');
        }
    }

    /**
     * Show registration form
     */
    public function showRegister(Request $request, Response $response): void
    {
        // Redirect if already authenticated
        if ($this->authService->isAuthenticated()) {
            $response->redirect('/tasks');
            return;
        }

        $response->view('auth.register', [
            'errors' => $this->session->getFlash('errors', []),
            'old' => $this->session->getFlash('old', []),
        ]);
    }

    /**
     * Process registration
     */
    public function register(Request $request, Response $response): void
    {
        // Get registration data
        $data = [
            'username' => $request->input('username', ''),
            'display_name' => $request->input('display_name', ''),
            'email' => $request->input('email', ''),
            'password' => $request->input('password', ''),
            'password_confirmation' => $request->input('password_confirmation', ''),
        ];

        // Attempt registration
        $result = $this->authService->register($data);

        if ($result['success']) {
            // Successful registration - redirect to login
            $this->session->flash('success', 'Registration successful! Please log in.');
            $response->redirect('/login');
        } else {
            // Failed registration - redirect back with errors
            $this->session->flash('errors', $result['errors']);
            $this->session->flash('old', [
                'username' => $data['username'],
                'display_name' => $data['display_name'],
                'email' => $data['email'],
            ]);
            $response->redirect('/register');
        }
    }

    /**
     * Process logout
     */
    public function logout(Request $request, Response $response): void
    {
        $this->authService->logout();
        $this->session->flash('success', 'You have been logged out successfully');
        $response->redirect('/login');
    }
}
