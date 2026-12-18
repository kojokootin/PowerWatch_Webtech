<?php

require_once __DIR__ . '/../lib/reader.php';

readerApi('POST', true, function (PDO $database, int $userId, array $input): array {
    $code = readerCode($input['deviceCode'] ?? null, 'deviceCode');

    readerStartAccountWrite($database, $userId);
    $existing = pairedReader($database, $userId);
    if ($existing !== null && $existing['device_code'] !== $code) {
        throw new ReaderRequestError('Unpair your current reader first.', 409);
    }

    $query = $database->prepare('SELECT id, user_id FROM devices WHERE device_code = ? FOR UPDATE');
    $query->execute([$code]);
    $device = $query->fetch();
    if ($device === false) {
        throw new ReaderRequestError('Device code not found.', 404);
    }
    if ($device['user_id'] !== null && (int) $device['user_id'] !== $userId) {
        throw new ReaderRequestError('This reader is already paired to another account.', 409);
    }
    if ($device['user_id'] === null) {
        $pair = $database->prepare(
            'UPDATE devices SET user_id = ?, last_seen_at = NULL, battery_pct = NULL, signal = NULL WHERE id = ?'
        );
        $pair->execute([$userId, $device['id']]);
    }
    $database->commit();

    return ['connected' => true, 'deviceCode' => $code];
});
