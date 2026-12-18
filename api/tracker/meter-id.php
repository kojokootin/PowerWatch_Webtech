<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$me = requireManager();
$input = body();

if (!array_key_exists('meterId', $input)) {
    fail('Enter your meter ID or leave it blank to clear it.', 400, 'meterId');
}

$meterId = meterId($input['meterId']);

$database = null;
try {
    $database = db();
    $householdId = startHouseholdWrite($database, $me['user_id'], true);
    $update = $database->prepare('UPDATE settings SET meter_id = ? WHERE household_id = ?');
    $update->execute([$meterId, $householdId]);

    if ($update->rowCount() === 0) {
        $query = $database->prepare('SELECT user_id FROM settings WHERE household_id = ?');
        $query->execute([$householdId]);
        if ($query->fetch() === false) {
            throw new HouseholdError('Household settings not found.', 404);
        }
    }
    $database->commit();
} catch (HouseholdError $error) {
    householdRequestError($database, $error);
} catch (PDOException $error) {
    if ($database !== null && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('PowerWatch meter ID: ' . $error->getMessage());
    if (($error->errorInfo[0] ?? null) === '42S22') {
        fail('Import database/meter_id.sql to enable meter IDs.', 503);
    }
    fail('Could not save the meter ID. Please try again.', 500);
}

ok(['meterId' => $meterId]);
