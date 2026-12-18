<?php

require_once __DIR__ . '/../lib/reader.php';

readerApi('POST', true, function (PDO $database, int $userId, array $input): array {
    $code = readerCode($input['deviceCode'] ?? null, 'deviceCode');

    $householdId = startHouseholdWrite($database, $userId, true);
    $existing = pairedReader($database, $householdId);
    if ($existing !== null && $existing['device_code'] !== $code) {
        throw new ReaderRequestError('Unpair your current reader first.', 409);
    }

    $query = $database->prepare('SELECT id, household_id FROM devices WHERE device_code = ? FOR UPDATE');
    $query->execute([$code]);
    $device = $query->fetch();
    if ($device === false) {
        throw new ReaderRequestError('Device code not found.', 404);
    }
    if ($device['household_id'] !== null && (int) $device['household_id'] !== $householdId) {
        throw new ReaderRequestError('This reader is already paired to another household.', 409);
    }
    if ($device['household_id'] === null) {
        $pair = $database->prepare(
            'UPDATE devices SET user_id = ?, household_id = ?, last_seen_at = NULL, battery_pct = NULL, `signal` = NULL WHERE id = ?'
        );
        $pair->execute([$userId, $householdId, $device['id']]);
    }
    $database->commit();

    return ['connected' => true, 'deviceCode' => $code];
});
