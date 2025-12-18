<?php
/**
 * HomeController - Simple controller for testing infrastructure
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

class HomeController
{
    public function index(Request $request, Response $response): void
    {
        // Check if client expects JSON
        if ($request->expectsJson()) {
            $response->json([
                'message' => 'Task Manager Comunitario API',
                'version' => '1.0.0',
                'status' => 'operational',
            ]);
        } else {
            // Return simple HTML for testing
            $response->send('<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Manager Comunitario</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 { color: #333; }
        .status { color: #28a745; font-weight: bold; }
        .links { margin-top: 20px; }
        .links a {
            display: inline-block;
            margin: 5px 10px 5px 0;
            padding: 10px 15px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .links a:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Task Manager Comunitario</h1>
        <p>Sistema de gestión de tareas y calendario comunitario</p>
        <p class="status">✓ Core infrastructure operational</p>

        <div class="links">
            <a href="/login">Login</a>
            <a href="/register">Registro</a>
            <a href="/tasks">Tareas</a>
            <a href="/calendar">Calendario</a>
        </div>

        <hr>
        <p><small>PHP ' . PHP_VERSION . ' | Clean Architecture</small></p>
    </div>
</body>
</html>');
        }
    }
}
