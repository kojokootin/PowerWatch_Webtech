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

$account = requireLogin();
$householdId = $account['household_id'];

try {
    $database = db();

    $query = $database->prepare('SELECT * FROM settings WHERE household_id = ?');
    $query->execute([$householdId]);
    $settings = $query->fetch();

    if ($settings === false) {
        fail('Dashboard settings are missing for this account.', 404);
    }

    $query = $database->prepare(
        'SELECT reading_date AS day, MAX(kwh) AS value, MIN(kwh) AS firstValue
         FROM readings
         WHERE household_id = ?
         GROUP BY reading_date
         ORDER BY reading_date'
    );
    $query->execute([$householdId]);
    $readings = $query->fetchAll();

    $query = $database->prepare('SELECT amount, topup_date, created_at FROM topups WHERE household_id = ?');
    $query->execute([$householdId]);
    $topUps = $query->fetchAll();
    $tip = $database->query('SELECT title, body FROM tips ORDER BY RAND() LIMIT 1')->fetch();

    ['kwhByDay' => $sampled, 'dailyRate' => $dailyRate] = simulatedMeterUsage($database, $householdId);

    $anchor = $readings === [] ? date('Y-m-d') : $readings[array_key_last($readings)]['day'];
    $historyStart = (new DateTimeImmutable($anchor))->modify('-62 days')->format('Y-m-d');
    $query = $database->prepare(
        'SELECT r.reading_date AS day, s.appliance_readings
         FROM simulated_meter_samples s JOIN readings r ON r.id = s.reading_id
         WHERE r.household_id = ? AND r.reading_date >= ? ORDER BY r.reading_date, r.id'
    );
    $query->execute([$householdId, $historyStart]);
    $applianceUsage = [];
    while ($row = $query->fetch()) {
        foreach (json_decode($row['appliance_readings'], true) as $reader) {
            $id = $reader['id'];
            $day = $row['day'];
            $applianceUsage[$id]['id'] = $id;
            $applianceUsage[$id]['name'] = $reader['name'];
            $applianceUsage[$id]['days'][$day] = ($applianceUsage[$id]['days'][$day] ?? 0) + $reader['wattMinutes'] / 60000;
        }
    }
} catch (PDOException $error) {
    error_log('PowerWatch dashboard: ' . $error->getMessage());
    fail('Could not load your dashboard figures.', 500);
}

$figures = figures($settings, $readings, $topUps, $sampled, $dailyRate);
checkAlerts($database, $account['user_id'], $settings, $figures);
try {
    $unread = $database->prepare('SELECT COUNT(*) FROM alerts WHERE user_id = ? AND is_read = 0');
    $unread->execute([$account['user_id']]);
    $unreadCount = (int) $unread->fetchColumn();
} catch (PDOException $error) {
    error_log('PowerWatch unread alerts: ' . $error->getMessage());
    $unreadCount = 0;
}

ok([
    'meterId' => $settings['meter_id'] ?? null,
    'householdRole' => $account['role'],
    'tip' => $tip ?: null,
    'applianceUsage' => array_values($applianceUsage),
    'unreadAlerts' => $unreadCount,
] + $figures);
