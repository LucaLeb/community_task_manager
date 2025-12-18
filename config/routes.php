<?php
/**
 * Route definitions
 * Returns closure that registers routes with the router
 */

use App\Core\Router;

return function (Router $router) {
    // Home route
    $router->get('/', 'HomeController@index');

    // Auth routes (public)
    $router->get('/login', 'AuthController@showLogin');
    $router->post('/login', 'AuthController@login', ['csrf']);
    $router->get('/register', 'AuthController@showRegister');
    $router->post('/register', 'AuthController@register', ['csrf']);
    $router->post('/logout', 'AuthController@logout', ['auth', 'csrf']);

    // Task routes (protected)
    $router->get('/tasks', 'TaskController@index', ['auth']);
    $router->get('/tasks/create', 'TaskController@create', ['auth']);
    $router->post('/tasks', 'TaskController@store', ['auth', 'csrf']);
    $router->post('/tasks/complete', 'TaskController@complete', ['auth', 'csrf']);

    // Calendar routes (protected)
    $router->get('/calendar', 'CalendarController@index', ['auth']);
    $router->get('/calendar/create', 'CalendarController@create', ['auth']);
    $router->post('/calendar', 'CalendarController@store', ['auth', 'csrf']);
    $router->post('/calendar/delete', 'CalendarController@delete', ['auth', 'csrf']);

    // Notification routes (future)
    $router->get('/notifications', 'NotificationController@index', ['auth']);
    $router->post('/notifications/{id}/read', 'NotificationController@markAsRead', ['auth', 'csrf']);

    // User routes (future)
    $router->get('/profile', 'UserController@profile', ['auth']);
    $router->get('/users/search', 'UserController@search', ['auth']);

    // ========================================
    // API Routes (JWT-based, for Android app)
    // ========================================

    // API Authentication (public)
    $router->post('/api/auth/login', 'Api\AuthApiController@login');
    $router->post('/api/auth/register', 'Api\AuthApiController@register');
    $router->post('/api/auth/logout', 'Api\AuthApiController@logout', ['jwt']);

    // API User (protected with JWT)
    $router->get('/api/me', 'Api\UserApiController@me', ['jwt']);

    // API Tasks (protected with JWT)
    $router->get('/api/tasks', 'Api\TaskApiController@index', ['jwt']);
    $router->post('/api/tasks/{id}/complete', 'Api\TaskApiController@complete', ['jwt']);

    // API Calendar (protected with JWT, read-only)
    $router->get('/api/calendar', 'Api\CalendarApiController@index', ['jwt']);

    // API Notifications (protected with JWT)
    $router->get('/api/notifications', 'Api\NotificationApiController@index', ['jwt']);
    $router->post('/api/notifications/{id}/read', 'Api\NotificationApiController@markAsRead', ['jwt']);

    // API Device Management (protected with JWT, for push notifications)
    $router->post('/api/devices/register', 'Api\DeviceApiController@register', ['jwt']);
    $router->post('/api/devices/unregister', 'Api\DeviceApiController@unregister', ['jwt']);
};
