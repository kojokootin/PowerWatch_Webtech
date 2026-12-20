<?php
/**
 * Task 11.3 - kWh per day for the dashboard chart.
 *
 * GET dashboard/usage-chart.php?days=30   (7 to 90, default 30)
 *
 * dailyUsage() already shares the usage between two readings equally across the
 * days between them, so days with no reading of their own still get a figure -
 * exactly as the dashboard's averages do. The window ends at the latest
 * reading, not today, so the chart shows the data that exists.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail('Use GET.', 405);
}

require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/calc.php';

$householdId = requireLogin()['household_id'];

$days = 30;

if (isset($_GET['days']) && $_GET['days'] !== '') {
    if (!ctype_digit((string) $_GET['days']) || (int) $_GET['days'] < 7 || (int) $_GET['days'] > 90) {
        fail('Days must be a whole number between 7 and 90.', 400, 'days');
    }

    $days = (int) $_GET['days'];
}

try {
    $database = db();

    $query = $database->prepare('SELECT tariff_per_kwh FROM settings WHERE household_id = ?');
    $query->execute([$householdId]);
    $settings = $query->fetch();

    if ($settings === false) {
        fail('Settings are missing for this account.', 404);
    }

    $tariff = (float) $settings['tariff_per_kwh'];

    $query = $database->prepare(
        'SELECT reading_date AS day, MAX(kwh) AS value, MIN(kwh) AS firstValue
         FROM readings
         WHERE household_id = ?
         GROUP BY reading_date
         ORDER BY reading_date'
    );
    $query->execute([$householdId]);
    $readings = $query->fetchAll();
    $sampled = simulatedMeterUsage($database, $householdId)['kwhByDay'];
} catch (PDOException $error) {
    error_log('PowerWatch usage chart: ' . $error->getMessage());
    fail('Could not load your usage chart.', 500);
}

$usage = dailyUsage($readings, $sampled);

// End the window at the latest reading, so a gap since the last reading does
// not push every bar off the chart.
$lastDay = $usage === [] ? null : array_key_last($usage);

$series = [];

if ($lastDay !== null) {
    $cursor = (new DateTimeImmutable($lastDay))->modify('-' . ($days - 1) . ' days');
    $end = new DateTimeImmutable($lastDay);

    for (; $cursor <= $end; $cursor = $cursor->modify('+1 day')) {
        $day = $cursor->format('Y-m-d');
        $kwh = $usage[$day] ?? 0.0;

        $series[] = [
            'day'     => $day,
            'kwh'     => round($kwh, 2),
            'costGhs' => round($kwh * $tariff, 2),
        ];
    }
}

ok([
    'days'            => $series,
    'tariffGhsPerKwh' => $tariff,
]);
