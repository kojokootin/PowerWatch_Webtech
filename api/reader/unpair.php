<?php

require_once __DIR__ . '/../lib/reader.php';

readerApi('POST', true, function (PDO $database, int $userId): array {
    $householdId = startHouseholdWrite($database, $userId, true);
    $clear = $database->prepare(
        'UPDATE devices SET user_id = NULL, household_id = NULL, last_seen_at = NULL, battery_pct = NULL, `signal` = NULL WHERE household_id = ?'
    );
    $clear->execute([$householdId]);
    $database->commit();

    return ['connected' => false];
});
