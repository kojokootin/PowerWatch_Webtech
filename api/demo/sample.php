<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST for a new demo sample.', 405);
}

$userId = requireLogin()['user_id'];
body();

$database = null;
try {
    $database = db();
    $database->beginTransaction();

    $initialize = $database->prepare(
        'INSERT INTO demo_meter_state (user_id, starting_kwh)
         SELECT ?, COALESCE((
             SELECT kwh FROM readings WHERE user_id = ?
             ORDER BY reading_date DESC, id DESC LIMIT 1
         ), 0)
         ON DUPLICATE KEY UPDATE user_id = demo_meter_state.user_id'
    );
    $initialize->execute([$userId, $userId]);

    $query = $database->prepare(
        'SELECT starting_kwh, elapsed_minutes, watt_minutes
         FROM demo_meter_state WHERE user_id = ? FOR UPDATE'
    );
    $query->execute([$userId]);
    $state = $query->fetch();

    // Each sample is the simulated power draw for one minute.
    $minute = (int) $state['elapsed_minutes'];
    $fridgeWatts = $minute % 8 < 4 ? 145 : 35;
    $fanWatts = $minute % 10 < 7 ? 65 : 0;
    $kettleWatts = $minute % 12 >= 3 && $minute % 12 < 5 ? 1800 : 0;
    $appliances = [
        'Fridge' => $fridgeWatts,
        'Fan' => $fanWatts,
        'Kettle' => $kettleWatts,
    ];

    $unmeteredWatts = 110 + ($minute % 5) * 14;
    $householdWatts = array_sum($appliances) + $unmeteredWatts;
    $wattMinutes = (int) $state['watt_minutes'] + $householdWatts;
    $elapsedMinutes = $minute + 1;

    $save = $database->prepare(
        'UPDATE demo_meter_state SET elapsed_minutes = ?, watt_minutes = ? WHERE user_id = ?'
    );
    $save->execute([$elapsedMinutes, $wattMinutes, $userId]);
    $database->commit();
} catch (PDOException $error) {
    if ($database !== null && $database->inTransaction()) {
        $database->rollBack();
    }

    error_log('PowerWatch live demo: ' . $error->getMessage());
    if (($error->errorInfo[0] ?? null) === '42S02') {
        fail('Import database/live_demo.sql before starting the simulation.', 503);
    }
    fail('Could not generate a live sample. Try again.', 500);
}

$usedKwh = $wattMinutes / 60000;
ok([
    'householdWatts' => $householdWatts,
    'cumulativeKwh' => round((float) $state['starting_kwh'] + $usedKwh, 4),
    'usedKwh' => round($usedKwh, 4),
    'elapsedMinutes' => $elapsedMinutes,
    'appliances' => $appliances,
    'unmeteredWatts' => $unmeteredWatts,
]);
