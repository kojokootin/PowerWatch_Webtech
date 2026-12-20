<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validate.php';

const APPLIANCE_CATEGORIES = ['cooling', 'cooking', 'lighting', 'entertainment', 'charging', 'other'];

function applianceRequest(string $method, callable $action): void
{
    header('Cache-Control: no-store');
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        fail("Use $method.", 405);
    }

    $account = requireLogin();
    $input = $method === 'POST' ? body() : [];
    $database = null;
    try {
        $database = db();
        $householdId = $method === 'POST'
            ? startHouseholdWrite($database, $account['user_id'])
            : $account['household_id'];
        $result = $action($database, $householdId, $input, $account['user_id']);
        if ($database->inTransaction()) {
            $database->commit();
        }
        ok($result);
    } catch (RuntimeException $error) {
        if ($database !== null && $database->inTransaction()) {
            $database->rollBack();
        }
        if ($error instanceof HouseholdError) {
            householdRequestError($database, $error);
        }
        error_log('PowerWatch appliances: ' . $error->getMessage());
        $state = $error instanceof PDOException ? ($error->errorInfo[0] ?? '') : '';
        if ($state === '42S02') {
            fail('Import database/appliances.sql to enable appliance tracking.', 503);
        }
        if ($state === '42S22') {
            fail('Import database/appliance_categories.sql to upgrade appliance tracking.', 503);
        }
        fail('Could not access your appliances. Please try again.', 503);
    }
}

function applianceId($input): int
{
    $id = (is_string($input) || is_int($input))
        ? filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    if ($id === false) {
        fail('Choose an appliance.', 400, 'applianceId');
    }

    return $id;
}

function applianceInteger($input, string $field, int $min, int $max, string $label): int
{
    $number = num($input, $field, $min, $max, $label);
    if (floor($number) !== $number) {
        fail("$label must be a whole number.", 400, $field);
    }

    return (int) $number;
}

function applianceCostEstimate(float $dailyKwh, float $tariff): array
{
    return [
        'kwhPerDay' => round($dailyKwh, 2),
        'costPerDayGhs' => round($dailyKwh * $tariff, 2),
        'costPerMonthGhs' => round($dailyKwh * 30 * $tariff, 2),
    ];
}
