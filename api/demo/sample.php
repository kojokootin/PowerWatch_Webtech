<?php

require_once __DIR__ . '/../lib/appliance-readers.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    readerApi('GET', true, static function (PDO $database, int $userId): ?array {
        $householdId = householdMembership($database, $userId)['household_id'];
        $state = applianceReaderPlayback($database, $householdId);
        if ((int) $state['elapsed'] === 0) {
            return null;
        }
        $query = $database->prepare(
            'SELECT s.appliance_readings, s.simulated_seconds, s.watt_minutes
             FROM simulated_meter_samples s JOIN readings r ON r.id = s.reading_id
             WHERE r.household_id = ? ORDER BY r.id DESC LIMIT 12'
        );
        $query->execute([$householdId]);
        $recent = $query->fetchAll();
        if ($recent === []) {
            return null;
        }
        $lastSample = $recent[0];
        $minutes = (int) $lastSample['simulated_seconds'] / 60;
        $history = array_map(static function (array $sample): array {
            $minutes = (int) $sample['simulated_seconds'] / 60;
            return [
                'meterWatts' => round((float) $sample['watt_minutes'] / $minutes, 2),
                'meterOnlyWatts' => meterOnlyPower(json_decode($sample['appliance_readings'], true),
                    (float) $sample['watt_minutes'], $minutes),
                'intervalMinutes' => $minutes,
            ];
        }, array_reverse($recent));
        return [
            'history' => $history,
            'householdWatts' => round((float) $lastSample['watt_minutes'] / $minutes, 2),
            'cumulativeKwh' => (float) latestMeterReading($database, $householdId)['kwh'],
            'usedKwh' => round((float) $state['energy'] / 60000, 6),
            'elapsedMinutes' => (int) $state['elapsed'] / 60,
            'appliances' => appliancePower(json_decode($lastSample['appliance_readings'], true), $minutes),
            'meterOnlyWatts' => meterOnlyPower(json_decode($lastSample['appliance_readings'], true),
                (float) $lastSample['watt_minutes'], $minutes),
        ];
    });
    return;
}

readerApi('POST', true, static function (PDO $database, int $userId, array $input): array {
    $minutes = readerInteger($input['minutes'] ?? 1, 'minutes', 1, 60, 'Simulated minutes');
    $householdId = startHouseholdWrite($database, $userId);
    $sources = applianceReaderSources($database, $householdId);
    $rows = applianceSampleRows();
    $state = applianceReaderPlayback($database, $householdId);

    $interval = simulatedMeterInterval($sources, $rows, intdiv((int) $state['elapsed'], 60), $minutes);
    $readers = $interval['readers'];
    $wattMinutes = $interval['wattMinutes'];
    $usedKwh = $wattMinutes / 60000;
    $last = latestMeterReading($database, $householdId);
    if ($last === null) {
        throw new ReaderRequestError('Add an opening meter reading before starting the simulation.', 409);
    }

    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $lastReport = !empty($last['reading_at']) ? new DateTimeImmutable($last['reading_at'], new DateTimeZone('UTC')) : null;
    $stamp = $lastReport !== null && $lastReport >= $now ? $lastReport->modify('+1 microsecond') : $now;
    $day = $stamp->format('Y-m-d');
    if ($day < $last['reading_date']) {
        throw new ReaderRequestError('The simulation date precedes your latest meter reading.', 409);
    }

    $daily = $database->prepare(
        'SELECT COALESCE(SUM(reader_pulses), 0) AS pulses, COALESCE(SUM(s.watt_minutes), 0) AS simulated_energy
         FROM readings r LEFT JOIN simulated_meter_samples s ON s.reading_id = r.id
         WHERE r.household_id = ? AND r.reading_date = ?'
    );
    $daily->execute([$householdId, $day]);
    $today = $daily->fetch();
    if ((float) $today['pulses'] / 1000 + (float) $today['simulated_energy'] / 60000 + $usedKwh > 100) {
        throw new ReaderRequestError('Reader usage cannot exceed 100 kWh per day.', 422);
    }

    $meter = round((float) $last['kwh'] + $usedKwh, 6);
    if ($meter >= 100000000) {
        throw new ReaderRequestError('The meter total exceeds the supported range.', 422);
    }

    $save = $database->prepare(
        "INSERT INTO readings (user_id, household_id, reading_date, kwh, source, reading_at, note)
         VALUES (?, ?, ?, ?, 'simulated_meter', ?, 'Simulated household meter')"
    );
    $save->execute([$userId, $householdId, $day, $meter, $stamp->format('Y-m-d H:i:s.u')]);
    $sample = $database->prepare(
        'INSERT INTO simulated_meter_samples (reading_id, simulated_seconds, watt_minutes, appliance_readings)
         VALUES (?, ?, ?, ?)'
    );
    $sample->execute([$database->lastInsertId(), $minutes * 60, $wattMinutes, json_encode($readers, JSON_THROW_ON_ERROR)]);
    $database->commit();

    return [
        'householdWatts' => round($wattMinutes / $minutes, 2),
        'intervalMinutes' => $minutes,
        'cumulativeKwh' => $meter,
        'usedKwh' => round(((float) $state['energy'] + $wattMinutes) / 60000, 6),
        'elapsedMinutes' => (int) $state['elapsed'] / 60 + $minutes,
        'appliances' => appliancePower($readers, $minutes),
        'meterOnlyWatts' => meterOnlyPower($readers, $wattMinutes, $minutes),
    ];
});
