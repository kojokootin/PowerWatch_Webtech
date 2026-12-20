<?php

require_once __DIR__ . '/reader.php';

/** Meter loads include all saved appliances, regardless of reader coverage. */
function applianceReaderSources(PDO $database, int $householdId): array
{
    $query = $database->prepare(
        'SELECT a.id, a.name, a.wattage, a.hours_per_day, a.quantity, r.appliance_id IS NOT NULL AS has_reader
         FROM appliances a LEFT JOIN appliance_readers r ON r.appliance_id = a.id
         WHERE a.household_id = ? ORDER BY a.id'
    );
    $query->execute([$householdId]);
    return $query->fetchAll();
}

function applianceSampleRows(): array
{
    $path = appConfig()['demo_samples_file'] ?? __DIR__ . '/../../database/live_demo_samples.csv';
    $rows = @file($path, FILE_IGNORE_NEW_LINES);
    if ($rows === false || array_shift($rows) !== 'Fridge,Fan,Kettle,Other loads' ||
        $rows === [] || preg_grep('/^[0-9]{1,5}(,[0-9]{1,5}){3}$/D', $rows, PREG_GREP_INVERT)
    ) {
        throw new ReaderRequestError('The saved demo samples are unavailable.', 503);
    }

    return $rows;
}

function simulatedMeterInterval(array $sources, array $rows, int $minute, int $minutes): array
{
    $background = 0;
    $sampleLoads = 0;
    for ($offset = 0; $offset < $minutes; $offset++) {
        [$fridge, $fan, $kettle, $other] = array_map('intval', explode(',', $rows[($minute + $offset) % count($rows)]));
        $background += $other;
        $sampleLoads += $fridge + $fan + $kettle;
    }

    $meter = $background + ($sources === [] ? $sampleLoads : 0);
    $readers = [];
    foreach ($sources as $source) {
        // Distribute each appliance's scheduled running minutes through its simulated day.
        $duty = (float) $source['hours_per_day'] / 24;
        $phase = $minute + (int) $source['id'];
        $onMinutes = floor(($phase + $minutes) * $duty) - floor($phase * $duty);
        $energy = round($onMinutes * (float) $source['wattage'] * (int) $source['quantity'], 4);
        $meter += $energy;

        if ($source['has_reader']) {
            $readers[] = [
                'id' => 'appliance-' . $source['id'],
                'name' => $source['name'],
                'wattMinutes' => $energy,
            ];
        }
    }

    return ['wattMinutes' => $meter, 'readers' => $readers];
}

function applianceReaderPlayback(PDO $database, int $householdId): array
{
    $query = $database->prepare(
        'SELECT COALESCE(SUM(s.simulated_seconds), 0) AS elapsed,
                COALESCE(SUM(s.watt_minutes), 0) AS energy
         FROM simulated_meter_samples s JOIN readings r ON r.id = s.reading_id
         WHERE r.household_id = ?'
    );
    $query->execute([$householdId]);
    return $query->fetch();
}

function appliancePower(array $readers, float $minutes): array
{
    return array_map(static function (array $reader) use ($minutes): array {
        return ['name' => $reader['name'], 'watts' => round($reader['wattMinutes'] / $minutes, 2)];
    }, $readers);
}

function meterOnlyPower(array $readers, float $meterWattMinutes, float $minutes): float
{
    return round(max(0, $meterWattMinutes - array_sum(array_column($readers, 'wattMinutes'))) / $minutes, 2);
}
