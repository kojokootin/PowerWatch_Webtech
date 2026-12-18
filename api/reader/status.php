<?php

require_once __DIR__ . '/../lib/reader.php';

readerApi('GET', true, function (PDO $database, int $userId): array {
    $membership = householdMembership($database, $userId);
    $householdId = $membership['household_id'];
    $device = pairedReader($database, $householdId);
    $lastSeen = $device['last_seen_at'] ?? null;
    $last = $device === null ? null : latestMeterReading($database, $householdId);
    $minutes = $lastSeen === null ? null : (time() - strtotime($lastSeen)) / 60;

    $countToday = 0;
    if ($device !== null) {
        $query = $database->prepare(
            'SELECT COUNT(*) FROM readings WHERE household_id = ? AND reader_device_id = ? AND reading_date = ?'
        );
        $query->execute([$householdId, $device['id'], date('Y-m-d')]);
        $countToday = (int) $query->fetchColumn();
    }

    return [
        'canManage' => $membership['role'] === 'manager',
        'connected' => $device !== null,
        'deviceCode' => $device['device_code'] ?? null,
        'online' => $minutes !== null && $minutes <= 30,
        'offlineWarning' => $minutes !== null && $minutes > 60,
        'lastSeenAt' => $lastSeen === null ? null : str_replace(' ', 'T', $lastSeen) . 'Z',
        'lastKwh' => $last === null ? null : (float) $last['kwh'],
        'batteryPct' => isset($device['battery_pct']) ? (int) $device['battery_pct'] : null,
        'signal' => $device['signal'] ?? null,
        'readingsToday' => $countToday
    ];
});
