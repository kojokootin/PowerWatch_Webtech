<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$userId = requireLogin()['user_id'];
$input = body();

if (!array_key_exists('meterId', $input)) {
    fail('Enter your meter ID or leave it blank to clear it.', 400, 'meterId');
}

$meterId = meterId($input['meterId']);

try {
    $database = db();
    $update = $database->prepare('UPDATE settings SET meter_id = ? WHERE user_id = ?');
    $update->execute([$meterId, $userId]);

    if ($update->rowCount() === 0) {
        $query = $database->prepare('SELECT user_id FROM settings WHERE user_id = ?');
        $query->execute([$userId]);
        if ($query->fetch() === false) {
            fail('Dashboard settings are missing for this account.', 404);
        }
    }
} catch (PDOException $error) {
    error_log('PowerWatch meter ID: ' . $error->getMessage());
    if (($error->errorInfo[0] ?? null) === '42S22') {
        fail('Import database/meter_id.sql to enable meter IDs.', 503);
    }
    fail('Could not save the meter ID. Please try again.', 500);
}

ok(['meterId' => $meterId]);
