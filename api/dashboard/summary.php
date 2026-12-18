<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail('Use GET.', 405);
}

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/calc.php';
require_once __DIR__ . '/../lib/alerts.php';

$userId = requireLogin()['user_id'];

try {
    $database = db();

    $query = $database->prepare('SELECT * FROM settings WHERE user_id = ?');
    $query->execute([$userId]);
    $settings = $query->fetch();

    if ($settings === false) {
        fail('Dashboard settings are missing for this account.', 404);
    }

    $query = $database->prepare(
        'SELECT reading_date AS day, MAX(kwh) AS value
         FROM readings
         WHERE user_id = ?
         GROUP BY reading_date
         ORDER BY reading_date'
    );
    $query->execute([$userId]);
    $readings = $query->fetchAll();

    // The front end treats this 404 as "brand-new account, nothing to show yet".
    if ($readings === []) {
        fail('No readings yet. Add your first meter reading.', 404);
    }

    $query = $database->prepare('SELECT amount, topup_date, created_at FROM topups WHERE user_id = ?');
    $query->execute([$userId]);
    $topUps = $query->fetchAll();

    // One energy-saving tip for the dashboard's tip card. null when the table is
    // empty, which the front end treats as "hide the card".
    $tip = $database->query('SELECT title, body FROM tips ORDER BY RAND() LIMIT 1')->fetch();
} catch (PDOException $error) {
    error_log('PowerWatch dashboard: ' . $error->getMessage());
    fail('Could not load your dashboard figures.', 500);
}

$figures = figures($settings, $readings, $topUps);
$figures['tip'] = $tip ?: null;

// Task 13.1. The dashboard is the only page that works out these figures, so
// the rules are checked here rather than on a schedule this project has no way
// to run. checkAlerts() raises each type at most once a day and swallows its
// own errors, so it cannot stop the dashboard loading.
checkAlerts($database, (int) $userId, $settings, $figures);

try {
    $query = $database->prepare('SELECT COUNT(*) AS unread FROM alerts WHERE user_id = ? AND is_read = 0');
    $query->execute([$userId]);
    $figures['unreadAlerts'] = (int) $query->fetch()['unread'];
} catch (PDOException $error) {
    error_log('PowerWatch unread alerts: ' . $error->getMessage());
    $figures['unreadAlerts'] = 0;
}

ok($figures);
