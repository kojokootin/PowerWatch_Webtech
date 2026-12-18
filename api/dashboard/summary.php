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
        'SELECT reading_date AS day, MAX(kwh) AS value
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
} catch (PDOException $error) {
    error_log('PowerWatch dashboard: ' . $error->getMessage());
    fail('Could not load your dashboard figures.', 500);
}

ok(['meterId' => $settings['meter_id'] ?? null, 'householdRole' => $account['role']] + figures($settings, $readings, $topUps));
