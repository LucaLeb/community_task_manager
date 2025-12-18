#!/usr/bin/env php
<?php
/**
 * CLI Worker: Check for upcoming calendar events and generate alerts
 *
 * This worker:
 * 1. Calculates dates 90 and 30 days in the future
 * 2. Finds calendar events matching those dates
 * 3. Generates notifications for all active users (fan-out)
 * 4. Avoids duplicates
 *
 * Usage:
 *   php cli/check_calendar_alerts.php [--verbose]
 *
 * Cron example (run daily at 5am):
 *   5 0 * * * cd /path/to/project && php cli/check_calendar_alerts.php >> storage/logs/calendar-alerts.log 2>&1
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
use App\Repositories\CalendarEventRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\UserRepository;
use App\Services\NotificationService;

// Parse command line arguments
$options = getopt('', ['verbose']);
$verbose = isset($options['verbose']);

// Load config
$dbConfig = require __DIR__ . '/../config/database.php';

// Initialize container and dependencies
$container = new Container();

// Bind Database
$container->singleton(Database::class, function ($c) use ($dbConfig) {
    $db = new Database();
    $db->connect($dbConfig);
    return $db;
});

// Bind Repositories
$container->bind(CalendarEventRepository::class, function ($c) {
    return new CalendarEventRepository($c->make(Database::class));
});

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

// Get services
$calendarRepo = $container->make(CalendarEventRepository::class);
$notificationService = $container->make(NotificationService::class);

// Start processing
$startTime = microtime(true);
echo sprintf("[%s] Starting calendar alert check\n", date('Y-m-d H:i:s'));

try {
    $totalAlerts = 0;

    // Check for events 90 days ahead
    $date90 = new DateTime('+90 days');
    $month90 = (int)$date90->format('n');  // 1-12
    $day90 = (int)$date90->format('j');    // 1-31

    echo sprintf("Checking for events on %s (90 days ahead)\n", $date90->format('Y-m-d'));

    $events90 = $calendarRepo->findByMonthDay($month90, $day90);
    echo sprintf("Found %d events for 90-day alert\n", count($events90));

    foreach ($events90 as $event) {
        $count = $notificationService->generateCalendarAlertNotifications(
            (int)$event['id'],
            $event['title'],
            'calendar_alert_90',
            90
        );

        if ($count > 0) {
            $totalAlerts += $count;
            if ($verbose) {
                echo sprintf("  ✓ Generated %d notifications for: %s\n", $count, $event['title']);
            }
        } else {
            if ($verbose) {
                echo sprintf("  - Skipped (already generated): %s\n", $event['title']);
            }
        }
    }

    // Check for events 30 days ahead
    $date30 = new DateTime('+30 days');
    $month30 = (int)$date30->format('n');
    $day30 = (int)$date30->format('j');

    echo sprintf("\nChecking for events on %s (30 days ahead)\n", $date30->format('Y-m-d'));

    $events30 = $calendarRepo->findByMonthDay($month30, $day30);
    echo sprintf("Found %d events for 30-day alert\n", count($events30));

    foreach ($events30 as $event) {
        $count = $notificationService->generateCalendarAlertNotifications(
            (int)$event['id'],
            $event['title'],
            'calendar_alert_30',
            30
        );

        if ($count > 0) {
            $totalAlerts += $count;
            if ($verbose) {
                echo sprintf("  ✓ Generated %d notifications for: %s\n", $count, $event['title']);
            }
        } else {
            if ($verbose) {
                echo sprintf("  - Skipped (already generated): %s\n", $event['title']);
            }
        }
    }

    // Summary
    $duration = round(microtime(true) - $startTime, 2);
    echo sprintf(
        "\n[%s] Completed: %d alerts generated in %.2fs\n",
        date('Y-m-d H:i:s'),
        $totalAlerts,
        $duration
    );

    exit(0);

} catch (\Exception $e) {
    echo sprintf(
        "[%s] FATAL ERROR: %s\n",
        date('Y-m-d H:i:s'),
        $e->getMessage()
    );
    exit(2);
}
