<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST for a new demo sample.', 405);
}

$account = requireLogin();
$userId = $account['user_id'];
body();

$samplesPath = appConfig()['demo_samples_file'] ?? __DIR__ . '/../../database/live_demo_samples.csv';
$samples = @file($samplesPath, FILE_IGNORE_NEW_LINES);
if ($samples === false
    || array_shift($samples) !== 'Fridge,Fan,Kettle,Other loads'
    || $samples === []
    || preg_grep('/^[0-9]{1,5}(,[0-9]{1,5}){3}$/D', $samples, PREG_GREP_INVERT)
) {
    error_log('PowerWatch live demo: saved sample dataset is missing or invalid.');
    fail('The saved demo samples are unavailable.', 503);
}

$database = null;
try {
    $database = db();
    $database->beginTransaction();

    $initialize = $database->prepare(
        'INSERT INTO demo_meter_state (user_id, starting_kwh)
         SELECT ?, COALESCE((
             SELECT kwh FROM readings WHERE household_id = ?
             ORDER BY reading_date DESC, id DESC LIMIT 1
         ), 0)
         ON DUPLICATE KEY UPDATE user_id = demo_meter_state.user_id'
    );
    $initialize->execute([$userId, $account['household_id']]);

    $query = $database->prepare(
        'SELECT starting_kwh, elapsed_minutes, watt_minutes
         FROM demo_meter_state WHERE user_id = ? FOR UPDATE'
    );
    $query->execute([$userId]);
    $state = $query->fetch();

    // Use the saved elapsed time so playback resumes at the next row.
    $minute = (int) $state['elapsed_minutes'];
    $row = $samples[$minute % count($samples)];
    [$fridgeWatts, $fanWatts, $kettleWatts, $unmeteredWatts] = array_map('intval', explode(',', $row));
    $appliances = [
        'Fridge' => $fridgeWatts,
        'Fan' => $fanWatts,
        'Kettle' => $kettleWatts,
    ];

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
    fail('Could not play the next demo sample. Try again.', 500);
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
