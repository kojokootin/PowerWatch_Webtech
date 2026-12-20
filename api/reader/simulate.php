<?php

require_once __DIR__ . '/../lib/reader.php';

readerApi('POST', true, function (PDO $database, int $userId, array $input): array {
    $hours = readerInteger($input['hours'] ?? 1, 'hours', 1, 24, 'Hours');

    $householdId = startHouseholdWrite($database, $userId);
    $device = pairedReader($database, $householdId, true);
    if ($device === null) {
        throw new ReaderRequestError('Pair a reader before running the simulation.', 409);
    }

    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $last = latestMeterReading($database, $householdId);
    $lastReport = isset($last['reading_at']) ? new DateTimeImmutable($last['reading_at'], new DateTimeZone('UTC')) : null;
    $sentAt = $lastReport !== null && $lastReport > $now ? $lastReport : $now;
    $quarterHourPulses = [150, 250, 350, 250];
    $count = $hours * 4;
    for ($i = 0; $i < $count; $i++) {
        // Every report represents 15 virtual minutes. The batch arrives now.
        $sentAt = $sentAt->modify('+1 microsecond');
        $result = storeReaderReport($database, $device, $sentAt, $quarterHourPulses[$i % 4], 92, 'good');
    }

    $database->commit();

    return [
        'readingsAdded' => $count,
        'usedKwh' => $hours,
        'lastKwh' => $result['lastKwh']
    ];
});
