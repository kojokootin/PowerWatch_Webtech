<?php

/**
 * Estimate kWh per day from cumulative meter readings, oldest first.
 * Each reading has a day (YYYY-MM-DD) and a value (kWh), with one reading per day.
 */
function dailyUsage(array $readings): array
{
    $usage = [];

    for ($index = 1, $count = count($readings); $index < $count; $index++) {
        $previous = $readings[$index - 1];
        $current = $readings[$index];
        $firstDay = new DateTimeImmutable($previous['day']);
        $lastDay = new DateTimeImmutable($current['day']);
        $days = (int) $firstDay->diff($lastDay)->format('%r%a');

        if ($days <= 0) {
            continue;
        }

        $usedKwh = (float) $current['value'] - (float) $previous['value'];
        $perDay = $usedKwh / $days;

        for ($day = $firstDay->modify('+1 day'); $day <= $lastDay; $day = $day->modify('+1 day')) {
            $usage[$day->format('Y-m-d')] = $perDay;
        }
    }

    return $usage;
}

/** Calculate dashboard figures from settings, grouped meter readings, and top-ups. */
function figures(array $settings, array $readings, array $topUps): array
{
    $dailyKwh = dailyUsage($readings);
    $latest = $readings === [] ? null : $readings[array_key_last($readings)];
    $openingAt = $settings['opening_credit_at'] ?? null;
    $openingDay = $openingAt ? substr($openingAt, 0, 10) : null;
    $asOf = new DateTimeImmutable($latest['day'] ?? $openingDay ?? 'today', new DateTimeZone('Africa/Accra'));
    $monthStart = $asOf->format('Y-m-01');
    $weekStart = $asOf->modify('-6 days')->format('Y-m-d');
    $daysSoFar = (int) $asOf->format('j');
    $tariff = (float) ($settings['tariff_per_kwh'] ?? 0);
    $budget = (float) ($settings['monthly_budget'] ?? 0);

    $monthKwh = 0.0;
    $weekKwh = 0.0;
    foreach ($dailyKwh as $day => $kwh) {
        if ($day >= $monthStart) {
            $monthKwh += $kwh;
        }
        if ($day >= $weekStart) {
            $weekKwh += $kwh;
        }
    }

    $dailyConsumption = null;
    $dailySpending = null;
    $daysBasedOn = 'your sign-up estimate';

    if ($dailyKwh !== []) {
        $lastSevenDays = $daysSoFar < 7;
        $dailyConsumption = $lastSevenDays ? $weekKwh / 7 : $monthKwh / $daysSoFar;
        $dailySpending = $dailyConsumption * $tariff;
        $daysBasedOn = $lastSevenDays ? 'your last 7 days' : 'your readings this month';
    } else {
        $usualAmount = (float) ($settings['usual_topup_amount'] ?? 0);
        $usualDays = (int) ($settings['usual_topup_days'] ?? 0);
        if ($usualAmount > 0 && $usualDays > 0) {
            $dailySpending = $usualAmount / $usualDays;
        }
    }

    $credit = (float) ($settings['opening_credit'] ?? 0);
    $latestKwh = $latest === null ? null : (float) $latest['value'];

    if ($openingDay !== null) {
        $openingKwh = null;
        foreach ($readings as $reading) {
            if ($reading['day'] > $openingDay) {
                break;
            }
            $openingKwh = (float) $reading['value'];
        }

        foreach ($topUps as $topUp) {
            if ($topUp['topup_date'] > $openingDay ||
                ($topUp['topup_date'] === $openingDay && ($topUp['created_at'] ?? '') >= $openingAt)) {
                $credit += (float) $topUp['amount'];
            }
        }

        if ($openingKwh !== null) {
            $credit -= ($latestKwh - $openingKwh) * $tariff;
        }
    }

    $daysRemaining = null;
    if ($tariff > 0) {
        if ($credit <= 0) {
            $daysRemaining = 0;
        } elseif ($dailySpending > 0) {
            $daysRemaining = (int) floor($credit / $dailySpending + 0.000000001);
        }
    }

    $monthCost = $monthKwh * $tariff;

    return [
        'periodLabel' => $asOf->format('F Y'),
        'lastUpdated' => $latest['day'] ?? null,
        'totalConsumptionKwh' => round($monthKwh, 2),
        'monthCostGhs' => round($monthCost, 2),
        'dailyConsumptionKwh' => $dailyConsumption === null ? null : round($dailyConsumption, 2),
        'dailySpendingGhs' => $dailySpending === null ? null : round($dailySpending, 2),
        'estimatedCreditGhs' => round(max(0, $credit), 2),
        'estimatedDaysRemaining' => $daysRemaining,
        'daysBasedOn' => $daysBasedOn,
        'monthlyBudgetGhs' => round($budget, 2),
        'budgetUsedPct' => $budget > 0 ? round($monthCost / $budget * 100, 1) : null,
        'projectedMonthCostGhs' => $dailySpending === null ? null : round($dailySpending * (int) $asOf->format('t'), 2),
        'tariffGhsPerKwh' => $tariff,
        'lastReadingKwh' => $latestKwh,
    ];
}