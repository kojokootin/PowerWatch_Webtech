<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

header('Cache-Control: no-store');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    fail('Use GET or POST.', 405);
}

$userId = requireLogin()['user_id'];

if ($method === 'POST') {
    $input = body();
    $name = text($input['name'] ?? null, 'name', 1, 100, 'Appliance name');
    $wattage = twoDecimals(
        num($input['wattage'] ?? null, 'wattage', 0.01, 999999.99, 'Wattage'),
        'wattage',
        'Wattage'
    );
    $hours = twoDecimals(
        num($input['hoursPerDay'] ?? null, 'hoursPerDay', 0, 24, 'Hours per day'),
        'hoursPerDay',
        'Hours per day'
    );
    $quantity = num($input['quantity'] ?? null, 'quantity', 1, 65535, 'Quantity');
    if (floor($quantity) !== $quantity) {
        fail('Quantity must be a whole number.', 400, 'quantity');
    }
}

try {
    $database = db();
    if ($method === 'POST') {
        $insert = $database->prepare(
            'INSERT INTO appliances (user_id, name, wattage, hours_per_day, quantity)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$userId, $name, $wattage, $hours, (int) $quantity]);
        ok([
            'name' => $name,
            'dailyKwh' => round($wattage * $hours * $quantity / 1000, 7)
        ]);
    }

    $list = $database->prepare(
        'SELECT name, wattage * hours_per_day * quantity * 0.001 AS dailyKwh
         FROM appliances WHERE user_id = ? ORDER BY id DESC'
    );
    $list->execute([$userId]);
    ok($list->fetchAll());
} catch (PDOException $error) {
    error_log('PowerWatch appliances: ' . $error->getMessage());
    if (($error->errorInfo[0] ?? null) === '42S02') {
        fail('Import database/appliances.sql to enable appliance tracking.', 503);
    }
    fail('Could not access your appliances. Please try again.', 503);
}
