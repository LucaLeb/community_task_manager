#!/usr/bin/env php
<?php
/**
 * CLI Worker: Process and send pending notifications
 *
 * This worker:
 * 1. Fetches notifications with is_sent=0
 * 2. Sends them through appropriate channel (web, push, email, etc.)
 * 3. Marks as sent
 *
 * Usage:
 *   php cli/process_notifications.php [--limit=100] [--verbose]
 *
 * Cron example (run every minute):
 *   * * * * * cd /path/to/project && php cli/process_notifications.php >> storage/logs/worker.log 2>&1
 */

declare(strict_types=1);

// Check if running from CLI
if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

// Autoloader
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Container;
use App\Core\Database;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;
use App\Services\NotificationService;
use App\Core\Notifications\WebChannel;
use App\Core\Notifications\PushChannel;
use App\Services\Push\FcmService;

// Parse command line arguments
$options = getopt('', ['limit::', 'verbose']);
$limit = isset($options['limit']) ? (int)$options['limit'] : 100;
$verbose = isset($options['verbose']);

// Load config
$dbConfig = require __DIR__ . '/../config/database.php';
$appConfig = require __DIR__ . '/../config/app.php';

// Initialize container and dependencies
$container = new Container();

// Bind Database
$container->singleton(Database::class, function ($c) use ($dbConfig) {
    $db = new Database();
    $db->connect($dbConfig);
    return $db;
});

// Bind Repositories
$container->bind(NotificationRepository::class, function ($c) {
    return new NotificationRepository($c->make(Database::class));
});

$container->bind(UserRepository::class, function ($c) {
    return new UserRepository($c->make(Database::class));
});

// Bind Services
$container->bind(NotificationService::class, function ($c) {
    return new NotificationService(
        $c->make(NotificationRepository::class),
        $c->make(UserRepository::class)
    );
});

// Create notification channels
$channels = [];

// Always use web channel
$webChannel = new WebChannel();
$channels[] = $webChannel;

// Add push channel if FCM is enabled
$fcmEnabled = $appConfig['fcm']['enabled'] ?? false;
if ($fcmEnabled) {
    $projectId = $appConfig['fcm']['project_id'] ?? '';
    $serviceAccountPath = $appConfig['fcm']['service_account_path'] ?? '';

    if (!empty($projectId) && !empty($serviceAccountPath)) {
        try {
            $fcmService = new FcmService($projectId, $serviceAccountPath);
            $pushChannel = new PushChannel($fcmService, $container->make(UserRepository::class));
            $channels[] = $pushChannel;

            if ($verbose) {
                echo "FCM push notifications enabled\n";
            }
        } catch (\Exception $e) {
            echo sprintf("[WARNING] FCM initialization failed: %s\n", $e->getMessage());
        }
    }
}

// Get services
$notificationService = $container->make(NotificationService::class);

// Start processing
$startTime = microtime(true);
echo sprintf("[%s] Starting notification processing (limit: %d)\n", date('Y-m-d H:i:s'), $limit);

try {
    // Fetch unsent notifications
    $notifications = $notificationService->getUnsentNotifications($limit);
    $totalCount = count($notifications);

    if ($totalCount === 0) {
        if ($verbose) {
            echo "No pending notifications to process\n";
        }
        exit(0);
    }

    echo sprintf("Found %d pending notifications\n", $totalCount);

    $successCount = 0;
    $errorCount = 0;

    // Process each notification
    foreach ($notifications as $notification) {
        try {
            // Send through all channels
            $channelResults = [];
            $anySuccess = false;

            foreach ($channels as $channel) {
                try {
                    $sent = $channel->send($notification);
                    $channelResults[$channel->getName()] = $sent;

                    if ($sent) {
                        $anySuccess = true;
                    }
                } catch (\Exception $e) {
                    $channelResults[$channel->getName()] = false;
                    echo sprintf(
                        "  ⚠ [#%d] Channel '%s' error: %s\n",
                        $notification['id'],
                        $channel->getName(),
                        $e->getMessage()
                    );
                }
            }

            // Mark as sent if at least one channel succeeded
            if ($anySuccess) {
                $notificationService->markAsSent((int)$notification['id']);
                $successCount++;

                if ($verbose) {
                    $channelsStr = implode(', ', array_keys(array_filter($channelResults)));
                    echo sprintf(
                        "  ✓ [#%d] Sent to user #%d via [%s]: %s\n",
                        $notification['id'],
                        $notification['user_id'],
                        $channelsStr,
                        $notification['title']
                    );
                }
            } else {
                $errorCount++;
                echo sprintf(
                    "  ✗ [#%d] Failed to send to user #%d (all channels failed)\n",
                    $notification['id'],
                    $notification['user_id']
                );
            }
        } catch (\Exception $e) {
            $errorCount++;
            echo sprintf(
                "  ✗ [#%d] Error: %s\n",
                $notification['id'],
                $e->getMessage()
            );
        }
    }

    // Summary
    $duration = round(microtime(true) - $startTime, 2);
    echo sprintf(
        "\n[%s] Completed: %d sent, %d errors, %.2fs\n",
        date('Y-m-d H:i:s'),
        $successCount,
        $errorCount,
        $duration
    );

    exit($errorCount > 0 ? 1 : 0);

} catch (\Exception $e) {
    echo sprintf(
        "[%s] FATAL ERROR: %s\n",
        date('Y-m-d H:i:s'),
        $e->getMessage()
    );
    exit(2);
}
