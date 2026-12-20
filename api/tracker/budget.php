<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Use POST.', 405);
}

$me = requireManager();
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

$database = null;
try {
    $database = db();
    $householdId = startHouseholdWrite($database, $me['user_id'], true);
    $update = $database->prepare(
        'UPDATE settings SET monthly_budget = ?, tariff_per_kwh = ? WHERE household_id = ?'
    );
    $update->execute([$monthlyBudgetGhs, $tariffGhsPerKwh, $householdId]);
    if ($update->rowCount() === 0) {
        $query = $database->prepare('SELECT household_id FROM settings WHERE household_id = ?');
        $query->execute([$householdId]);
        if ($query->fetchColumn() === false) {
            throw new HouseholdError('Household settings not found.', 404);
        }
    }
    $database->commit();
} catch (RuntimeException $error) {
    householdRequestError($database, $error);
}

ok([
    'monthlyBudgetGhs' => $monthlyBudgetGhs,
    'tariffGhsPerKwh' => $tariffGhsPerKwh
]);