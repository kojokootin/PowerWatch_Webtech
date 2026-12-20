<?php
/**
 * Task 11.1 - everything recorded in a month, plus that month's totals.
 *
 * GET history/entries.php?month=2026-11&limit=5   (both optional)
 *
 * `month` defaults to the month of the user's latest reading, not the calendar
 * month, so the page opens on the month that actually has data - the same month
 * the dashboard reports. `limit` without `month` returns the newest entries
 * across every month, which is what the dashboard's recent-activity list wants.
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

$monthGiven = isset($_GET['month']) && $_GET['month'] !== '';
$limitGiven = isset($_GET['limit']) && $_GET['limit'] !== '';

if ($monthGiven && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $_GET['month'])) {
    fail('Enter a month as YYYY-MM.', 400, 'month');
}

$limit = null;

if ($limitGiven) {
    if (!ctype_digit((string) $_GET['limit']) || (int) $_GET['limit'] < 1 || (int) $_GET['limit'] > 200) {
        fail('Limit must be a whole number between 1 and 200.', 400, 'limit');
    }

    $limit = (int) $_GET['limit'];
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

    // One reading per day, highest wins, for the usage maths.
    $query = $database->prepare(
        'SELECT reading_date AS day, MAX(kwh) AS value, MIN(kwh) AS firstValue
         FROM readings
         WHERE household_id = ?
         GROUP BY reading_date
         ORDER BY reading_date'
    );
    $query->execute([$householdId]);
    $readings = $query->fetchAll();

    // Default to the month holding the latest reading, so the page opens on data.
    $month = $monthGiven
        ? (string) $_GET['month']
        : ($readings === [] ? date('Y-m') : substr((string) $readings[array_key_last($readings)]['day'], 0, 7));

    // Usage is shared across the days between readings, exactly as the dashboard does it.
    $usedKwh = 0.0;
    $sampled = simulatedMeterUsage($database, $householdId)['kwhByDay'];

    foreach (dailyUsage($readings, $sampled) as $day => $kwh) {
        if (str_starts_with($day, $month)) {
            $usedKwh += $kwh;
        }
    }

    $query = $database->prepare(
        'SELECT COALESCE(SUM(amount), 0) AS total
         FROM topups
         WHERE household_id = ? AND DATE_FORMAT(topup_date, \'%Y-%m\') = ?'
    );
    $query->execute([$householdId, $month]);
    $toppedUpGhs = (float) $query->fetch()['total'];

    // Readings and top-ups merged into one list, newest first.
    // Each half of the UNION needs its own placeholders: with EMULATE_PREPARES
    // off, a named placeholder cannot be reused.
    $wholeHistory = $limitGiven && !$monthGiven;

    $sql =
        "SELECT id, 'reading' AS type, reading_date AS date, kwh AS value, note, source, created_at
           FROM readings
          WHERE household_id = :user1"
        . ($wholeHistory ? '' : " AND DATE_FORMAT(reading_date, '%Y-%m') = :month1")
        . " UNION ALL
         SELECT id, 'topup' AS type, topup_date AS date, amount AS value, note, 'manual' AS source, created_at
           FROM topups
          WHERE household_id = :user2"
        . ($wholeHistory ? '' : " AND DATE_FORMAT(topup_date, '%Y-%m') = :month2")
        . ' ORDER BY date DESC, created_at DESC, id DESC';

    if ($limit !== null) {
        $sql .= ' LIMIT ' . $limit; // already checked to be a small whole number
    }

    $query = $database->prepare($sql);
    $parameters = ['user1' => $householdId, 'user2' => $householdId];

    if (!$wholeHistory) {
        $parameters['month1'] = $month;
        $parameters['month2'] = $month;
    }

    $query->execute($parameters);

    $entries = [];

    foreach ($query->fetchAll() as $row) {
        $entries[] = [
            'id'     => (int) $row['id'],
            'type'   => $row['type'],
            'date'   => $row['date'],
            'value'  => round((float) $row['value'], 2),
            'note'   => $row['note'],
            'source' => $row['source'],
        ];
    }
} catch (PDOException $error) {
    error_log('PowerWatch history: ' . $error->getMessage());
    fail('Could not load your history.', 500);
}

ok([
    'month'   => $month,
    'totals'  => [
        'usedKwh'     => round($usedKwh, 2),
        'costGhs'     => round($usedKwh * $tariff, 2),
        'toppedUpGhs' => round($toppedUpGhs, 2),
    ],
    'entries' => $entries,
]);
