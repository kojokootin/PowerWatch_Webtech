<?php
/**
 * Task 12.3 - everything on the settings page, in one reply.
 *
 * The tariff and the monthly budget are shown here but saved by
 * api/tracker/budget.php, which already owns those two columns. settings/save.php
 * writes only the fields this group adds, so no two endpoints write the same
 * column.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail('Use GET.', 405);
}

require_once __DIR__ . '/../lib/auth.php';

$householdId = requireLogin()['household_id'];

try {
    $query = db()->prepare('SELECT * FROM settings WHERE household_id = ?');
    $query->execute([$householdId]);
    $settings = $query->fetch();
} catch (PDOException $error) {
    error_log('PowerWatch settings: ' . $error->getMessage());
    fail('Could not load your settings.', 500);
}

if ($settings === false) {
    fail('User settings not found.', 404);
}

ok([
    // Read-only here; the tracker page saves these two.
    'tariffGhsPerKwh'     => (float) $settings['tariff_per_kwh'],
    'monthlyBudgetGhs'    => (float) $settings['monthly_budget'],

    'usualTopUpGhs'       => $settings['usual_topup_amount'] === null
        ? null
        : (float) $settings['usual_topup_amount'],
    'usualTopUpDays'      => $settings['usual_topup_days'] === null
        ? null
        : (int) $settings['usual_topup_days'],

    'lowCreditDays'       => (int) $settings['low_credit_days'],
    'budgetWarnPct'       => (int) $settings['budget_warn_pct'],
    'readingReminderDays' => (int) $settings['reading_reminder_days'],
]);
