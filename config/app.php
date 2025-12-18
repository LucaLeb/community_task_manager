<?php
/**
 * Application configuration
 */

return [
    'name' => 'Task Manager Comunitario',
    'env' => 'development', // production, development
    'debug' => true,
    'timezone' => 'America/Argentina/Buenos_Aires',

    'session' => [
        'lifetime' => 1800, // 30 minutes
        'secure' => false, // Set true in production with HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ],

    'csrf' => [
        'enabled' => true,
        'token_name' => 'csrf_token',
    ],

    'rate_limit' => [
        'enabled' => true,
        'max_requests' => 60,
        'window' => 60, // seconds
    ],

    'jwt' => [
        // IMPORTANT: Change this secret in production!
        // Generate with: openssl rand -base64 64
        'secret' => getenv('JWT_SECRET') ?: 'CHANGE_THIS_SECRET_IN_PRODUCTION_USE_LONG_RANDOM_STRING_AT_LEAST_32_CHARS',
        'expiration' => 86400, // 24 hours
        'algorithm' => 'HS256',
    ],

    'fcm' => [
        // Firebase Cloud Messaging configuration
        'enabled' => getenv('FCM_ENABLED') === 'true' || getenv('FCM_ENABLED') === '1',
        'project_id' => getenv('FCM_PROJECT_ID') ?: '',
        'service_account_path' => getenv('FCM_SERVICE_ACCOUNT_PATH') ?: __DIR__ . '/../storage/firebase-service-account.json',
    ],
];
