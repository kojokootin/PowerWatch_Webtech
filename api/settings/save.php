<?php
/**
 * Task 12.3 - save the alert levels and the usual top-up.
 *
 * The ranges match the CHECK constraints in the schema, so a value that would
 * be refused by the database is refused here first, with a message the user
 * can act on.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$me = requireManager();
$in = body();

/** A whole number inside a range, for the day and percentage settings. */
function wholeNumber($value, string $field, int $min, int $max, string $label): int
{
    $number = num($value, $field, $min, $max, $label);

    if ((int) $number != $number) {
        fail("$label must be a whole number.", 400, $field);
    }

    return (int) $number;
}

$usualTopUpGhs = twoDecimals(
    num($in['usualTopUpGhs'] ?? null, 'usualTopUpGhs', 1, 5000, 'Usual top-up'),
    'usualTopUpGhs',
    'Usual top-up'
);

$usualTopUpDays      = wholeNumber($in['usualTopUpDays'] ?? null, 'usualTopUpDays', 1, 90, 'Days it usually lasts');
$lowCreditDays       = wholeNumber($in['lowCreditDays'] ?? null, 'lowCreditDays', 1, 14, 'Low credit warning');
$budgetWarnPct       = wholeNumber($in['budgetWarnPct'] ?? null, 'budgetWarnPct', 50, 100, 'Budget warning');
$readingReminderDays = wholeNumber($in['readingReminderDays'] ?? null, 'readingReminderDays', 1, 30, 'Reading reminder');

try {
    $database = db();
    $householdId = startHouseholdWrite($database, $me['user_id'], true);
    $query = $database->prepare(
        'UPDATE settings
         SET usual_topup_amount = ?, usual_topup_days = ?,
             low_credit_days = ?, budget_warn_pct = ?, reading_reminder_days = ?
         WHERE household_id = ?'
    );

    $query->execute([
        $usualTopUpGhs,
        $usualTopUpDays,
        $lowCreditDays,
        $budgetWarnPct,
        $readingReminderDays,
        $householdId,
    ]);

    // rowCount() is 0 both when nothing changed and when there is no row, so
    // check which it was before reporting a 404.
    if ($query->rowCount() === 0) {
        $query = $database->prepare('SELECT user_id FROM settings WHERE household_id = ?');
        $query->execute([$householdId]);

        if ($query->fetch() === false) {
            fail('User settings not found.', 404);
        }
    }
    $database->commit();
} catch (HouseholdError $error) {
    householdRequestError($database, $error);
} catch (PDOException $error) {
    if (isset($database) && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('PowerWatch settings save: ' . $error->getMessage());
    fail('Could not save your settings.', 500);
}

ok([
    'usualTopUpGhs'       => $usualTopUpGhs,
    'usualTopUpDays'      => $usualTopUpDays,
    'lowCreditDays'       => $lowCreditDays,
    'budgetWarnPct'       => $budgetWarnPct,
    'readingReminderDays' => $readingReminderDays,
    'message'             => 'Settings saved.',
]);
