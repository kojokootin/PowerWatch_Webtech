<?php

require_once __DIR__ . '/../lib/appliances.php';

applianceRequest('GET', function (PDO $database, int $householdId): array {
    $settings = $database->prepare('SELECT tariff_per_kwh FROM settings WHERE household_id = ?');
    $settings->execute([$householdId]);
    $tariff = (float) $settings->fetchColumn();

    $list = $database->prepare(
        'SELECT id, name, category, wattage, hours_per_day, quantity
         FROM appliances WHERE household_id = ? ORDER BY (wattage * hours_per_day * quantity) DESC, id ASC'
    );
    $list->execute([$householdId]);

    $appliances = [];
    $totalKwh = 0.0;
    foreach ($list as $row) {
        $dailyKwh = (float) $row['wattage'] * (float) $row['hours_per_day'] * (int) $row['quantity'] / 1000;
        $totalKwh += $dailyKwh;
        $appliances[] = [
            'applianceId' => (int) $row['id'],
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'ratedPowerW' => (float) $row['wattage'],
            'hoursPerDay' => (float) $row['hours_per_day'],
            'quantity' => (int) $row['quantity'],
            'dailyKwh' => round($dailyKwh, 7),
            'monthlyCostGhs' => round($dailyKwh * 30 * $tariff, 2)
        ] + applianceCostEstimate($dailyKwh, $tariff);
    }

    foreach ($appliances as &$appliance) {
        $appliance['sharePct'] = $totalKwh * $tariff > 0
            ? round($appliance['dailyKwh'] / $totalKwh * 100, 1)
            : 0;
    }
    unset($appliance);

    return [
        'appliances' => $appliances,
        'totalKwhPerDay' => round($totalKwh, 2),
        'totalPerMonthGhs' => round($totalKwh * 30 * $tariff, 2),
        'totalDailyKwh' => round($totalKwh, 7),
        'totalMonthlyCostGhs' => round($totalKwh * 30 * $tariff, 2),
        'tariffGhsPerKwh' => $tariff
    ];
});
