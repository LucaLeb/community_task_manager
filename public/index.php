<?php
/**
 * Front Controller - Single entry point for all requests
 */

declare(strict_types=1);

// Autoloader
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Router;
use App\Core\Container;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\Session;
use App\Core\Auth\JwtService;
use App\Repositories\UserRepository;
use App\Repositories\TaskRepository;
use App\Repositories\CalendarEventRepository;
use App\Repositories\NotificationRepository;
use App\Services\AuthService;
use App\Services\UserService;
use App\Services\TaskService;
use App\Services\CalendarService;
use App\Services\NotificationService;
use App\Validators\UserValidator;
use App\Validators\TaskValidator;
use App\Validators\CalendarValidator;

// Error handling for development
$appConfig = require __DIR__ . '/../config/app.php';
$dbConfig = require __DIR__ . '/../config/database.php';

if ($appConfig['debug']) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Set timezone
date_default_timezone_set($appConfig['timezone']);

// Initialize container
$container = new Container();

// Bind Database as singleton
$container->singleton(Database::class, function ($c) use ($dbConfig) {
    $db = new Database();
    $db->connect($dbConfig);
    return $db;
});

// Bind Session as singleton
$container->singleton(Session::class, function ($c) {
    $session = new Session();
    $session->start();
    return $session;
});

// Bind Request
$container->singleton(Request::class, function ($c) {
    return new Request();
});

// Bind Response
$container->bind(Response::class, function ($c) {
    return new Response();
});

// Bind Repositories
$container->bind(UserRepository::class, function ($c) {
    return new UserRepository($c->make(Database::class));
});

$container->bind(TaskRepository::class, function ($c) {
    return new TaskRepository($c->make(Database::class));
});

$container->bind(CalendarEventRepository::class, function ($c) {
    return new CalendarEventRepository($c->make(Database::class));
});

$container->bind(NotificationRepository::class, function ($c) {
    return new NotificationRepository($c->make(Database::class));
});

// Bind Validators
$container->bind(UserValidator::class, function ($c) {
    return new UserValidator();
});

$container->bind(TaskValidator::class, function ($c) {
    return new TaskValidator();
});

$container->bind(CalendarValidator::class, function ($c) {
    return new CalendarValidator();
});

// Bind Services
$container->bind(AuthService::class, function ($c) {
    return new AuthService(
        $c->make(UserRepository::class),
        $c->make(Session::class),
        $c->make(UserValidator::class)
    );
});

$container->bind(UserService::class, function ($c) {
    return new UserService($c->make(UserRepository::class));
});

$container->bind(NotificationService::class, function ($c) {
    return new NotificationService(
        $c->make(NotificationRepository::class),
        $c->make(UserRepository::class)
    );
});

$container->bind(TaskService::class, function ($c) {
    return new TaskService(
        $c->make(TaskRepository::class),
        $c->make(UserRepository::class),
        $c->make(TaskValidator::class),
        $c->make(NotificationService::class)
    );
});

$container->bind(CalendarService::class, function ($c) {
    return new CalendarService(
        $c->make(CalendarEventRepository::class),
        $c->make(CalendarValidator::class)
    );
});

// Bind JWT Service
$container->singleton(JwtService::class, function ($c) use ($appConfig) {
    return new JwtService(
        $appConfig['jwt']['secret'],
        $appConfig['jwt']['expiration']
    );
});

// Bind Middleware
$container->bind(\App\Core\Middleware\AuthMiddleware::class, function ($c) {
    return new \App\Core\Middleware\AuthMiddleware(
        $c->make(Session::class)
    );
});

$container->bind(\App\Core\Middleware\CsrfMiddleware::class, function ($c) {
    return new \App\Core\Middleware\CsrfMiddleware(
        $c->make(Session::class)
    );
});

$container->bind(\App\Core\Middleware\JwtMiddleware::class, function ($c) {
    return new \App\Core\Middleware\JwtMiddleware(
        $c->make(JwtService::class)
    );
});

// Bind Controllers
$container->bind(\App\Controllers\AuthController::class, function ($c) {
    return new \App\Controllers\AuthController(
        $c->make(AuthService::class),
        $c->make(Session::class)
    );
});

$container->bind(\App\Controllers\HomeController::class, function ($c) {
    return new \App\Controllers\HomeController();
});

$container->bind(\App\Controllers\TaskController::class, function ($c) {
    return new \App\Controllers\TaskController(
        $c->make(TaskService::class),
        $c->make(UserService::class),
        $c->make(Session::class)
    );
});

$container->bind(\App\Controllers\CalendarController::class, function ($c) {
    return new \App\Controllers\CalendarController(
        $c->make(CalendarService::class),
        $c->make(Session::class)
    );
});

// Bind API Controllers
$container->bind(\App\Controllers\Api\AuthApiController::class, function ($c) {
    return new \App\Controllers\Api\AuthApiController(
        $c->make(AuthService::class),
        $c->make(JwtService::class)
    );
});

$container->bind(\App\Controllers\Api\UserApiController::class, function ($c) {
    return new \App\Controllers\Api\UserApiController(
        $c->make(UserService::class)
    );
});

$container->bind(\App\Controllers\Api\TaskApiController::class, function ($c) {
    return new \App\Controllers\Api\TaskApiController(
        $c->make(TaskService::class)
    );
});

$container->bind(\App\Controllers\Api\CalendarApiController::class, function ($c) {
    return new \App\Controllers\Api\CalendarApiController(
        $c->make(CalendarService::class)
    );
});

$container->bind(\App\Controllers\Api\NotificationApiController::class, function ($c) {
    return new \App\Controllers\Api\NotificationApiController(
        $c->make(NotificationService::class)
    );
});

$container->bind(\App\Controllers\Api\DeviceApiController::class, function ($c) {
    return new \App\Controllers\Api\DeviceApiController(
        $c->make(UserRepository::class)
    );
});

// Create request/response instances
$request = $container->make(Request::class);
$response = $container->make(Response::class);

// Initialize router
$router = new Router($container);

// Load routes
$routeLoader = require __DIR__ . '/../config/routes.php';
$routeLoader($router);

// Dispatch request
try {
    $router->dispatch($request, $response);
} catch (\Exception $e) {
    // Global error handler
    if ($response->isSent()) {
        return;
    }

    if ($appConfig['debug']) {
        $response->setStatusCode(500)->json([
            'error' => 'Application error',
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
    } else {
        $response->setStatusCode(500)->json([
            'error' => 'Internal server error',
        ]);
    }
}
