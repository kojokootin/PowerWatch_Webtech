<?php
/**
 * Task 14.1 - the user's appliances with an estimated cost for each.
 *
 * One prepaid meter reports a single total, so it cannot say which appliance
 * used what. These figures are estimates worked out from the watts, hours and
 * quantity the user entered:
 *
 *   kWh a day = watts x hours x quantity / 1000
 *   cost      = kWh x the user's tariff
 *
 * sharePct is each appliance's share of the estimated total, not of the meter's
 * actual usage, so the two can disagree. The front end says so on the page.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail('Use GET.', 405);
}

require_once __DIR__ . '/../lib/auth.php';

$userId = requireLogin()['user_id'];

try {
    $pdo = db();

    $query = $pdo->prepare('SELECT tariff_per_kwh FROM settings WHERE user_id = ?');
    $query->execute([$userId]);
    $settings = $query->fetch();

    if ($settings === false) {
        fail('User settings not found.', 404);
    }

    $query = $pdo->prepare(
        'SELECT id, name, category, rated_power_w, hours_per_day, quantity
         FROM appliances
         WHERE user_id = ?
         ORDER BY rated_power_w * hours_per_day * quantity DESC, name'
    );
    $query->execute([$userId]);
    $rows = $query->fetchAll();
} catch (PDOException $error) {
    error_log('PowerWatch appliances: ' . $error->getMessage());
    fail('Could not load your appliances.', 500);
}

$tariff = (float) $settings['tariff_per_kwh'];

$appliances = [];
$totalKwhPerDay = 0.0;

foreach ($rows as $row) {
    $kwhPerDay = (int) $row['rated_power_w'] * (float) $row['hours_per_day'] * (int) $row['quantity'] / 1000;
    $totalKwhPerDay += $kwhPerDay;

    $appliances[] = [
        'id'           => (int) $row['id'],
        'name'         => $row['name'],
        'category'     => $row['category'],
        'ratedPowerW'  => (int) $row['rated_power_w'],
        'hoursPerDay'  => (float) $row['hours_per_day'],
        'quantity'     => (int) $row['quantity'],
        'kwhPerDay'    => round($kwhPerDay, 2),
        'costPerDayGhs'   => round($kwhPerDay * $tariff, 2),
        'costPerMonthGhs' => round($kwhPerDay * $tariff * 30, 2),
        // Filled in below, once the total is known.
        'sharePct'     => null,
    ];
}

foreach ($appliances as $index => $appliance) {
    $appliances[$index]['sharePct'] = $totalKwhPerDay > 0
        ? round($appliance['kwhPerDay'] / $totalKwhPerDay * 100, 1)
        : null;
}

ok([
    'appliances'      => $appliances,
    'totalKwhPerDay'  => round($totalKwhPerDay, 2),
    'totalPerDayGhs'  => round($totalKwhPerDay * $tariff, 2),
    'totalPerMonthGhs'=> round($totalKwhPerDay * $tariff * 30, 2),
    'tariffGhsPerKwh' => $tariff,
]);
