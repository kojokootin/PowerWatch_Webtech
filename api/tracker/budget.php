<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Use POST.', 405);
}

$me = requireLogin();
$in = body();

$monthlyBudgetGhs = twoDecimals(
    num($in['monthlyBudgetGhs'] ?? null, 'monthlyBudgetGhs', 10, 5000, 'Monthly budget'),
    'monthlyBudgetGhs',
    'Monthly budget'
);

$tariffGhsPerKwh = twoDecimals(
    num($in['tariffGhsPerKwh'] ?? null, 'tariffGhsPerKwh', 0.10, 10, 'Tariff'),
    'tariffGhsPerKwh',
    'Tariff'
);

$st = db()->prepare(
    'UPDATE settings
     SET monthly_budget = ?, tariff_per_kwh = ?
     WHERE user_id = ?'
);

$st->execute([
    $monthlyBudgetGhs,
    $tariffGhsPerKwh,
    $me['user_id']
]);

if ($st->rowCount() === 0) {
    $st = db()->prepare(
        'SELECT user_id
         FROM settings
         WHERE user_id = ?'
    );

    $st->execute([$me['user_id']]);

    if (!$st->fetch()) {
        fail('User settings not found.', 404);
    }
}

ok([
    'monthlyBudgetGhs' => $monthlyBudgetGhs,
    'tariffGhsPerKwh' => $tariffGhsPerKwh
]);