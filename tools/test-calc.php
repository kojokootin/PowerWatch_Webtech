<?php
/**
 * Task 7.4 - Check the numbers with 5 test cases.
 *
 * Runs each case from the tracker against the real HTTP endpoints, re-importing
 * schema.sql + seed.sql between cases so every case starts from the same data.
 *
 * Run from the project root:   php tools/test-calc.php
 */

require_once __DIR__ . '/test-lib.php';

echo "PowerWatch task 7.4 - calculator check\n";

// Case 1: fresh seed, nothing changed.
echo "Case 1: fresh seed\n";
reseed();
signIn(DEMO_EMAIL);
$figures = summary();
check('1', 'totalConsumptionKwh',    145.0,  $figures['totalConsumptionKwh']);
check('1', 'monthCostGhs',           174.00, $figures['monthCostGhs']);
check('1', 'estimatedCreditGhs',      42.00, $figures['estimatedCreditGhs']);
check('1', 'estimatedDaysRemaining',      6, $figures['estimatedDaysRemaining']);
check('1', 'budgetUsedPct',            69.6, $figures['budgetUsedPct']);

// Case 2: add a reading of 18995 on 2026-11-26.
echo "Case 2: + reading 18995 on 2026-11-26\n";
reseed();
signIn(DEMO_EMAIL);
post('tracker/meter-reading.php', ['meterKwh' => 18995, 'readingDate' => '2026-11-26', 'note' => '']);
$figures = summary();
check('2', 'totalConsumptionKwh',    152.0,  $figures['totalConsumptionKwh']);
check('2', 'estimatedCreditGhs',      33.60, $figures['estimatedCreditGhs']);
check('2', 'estimatedDaysRemaining',      4, $figures['estimatedDaysRemaining']);
check('2', 'budgetUsedPct',            73.0, $figures['budgetUsedPct']);

// Case 3: case 2, then a top-up of 100 dated today.
echo "Case 3: + top-up of GHS 100 dated today\n";
reseed();
signIn(DEMO_EMAIL);
post('tracker/meter-reading.php', ['meterKwh' => 18995, 'readingDate' => '2026-11-26', 'note' => '']);
post('tracker/top-up.php', ['amountGhs' => 100, 'topupDate' => date('Y-m-d'), 'note' => '']);
$figures = summary();
check('3', 'estimatedCreditGhs',     133.60, $figures['estimatedCreditGhs']);
check('3', 'estimatedDaysRemaining',     19, $figures['estimatedDaysRemaining']);

// Case 4: fresh seed with the tariff raised to 1.50.
echo "Case 4: fresh seed, tariff 1.50\n";
reseed();
signIn(DEMO_EMAIL);
post('tracker/budget.php', ['monthlyBudgetGhs' => 250, 'tariffGhsPerKwh' => 1.50]);
$figures = summary();
check('4', 'monthCostGhs',           217.50, $figures['monthCostGhs']);
check('4', 'estimatedCreditGhs',       0.00, $figures['estimatedCreditGhs']);
check('4', 'estimatedDaysRemaining',      0, $figures['estimatedDaysRemaining']);
check('4', 'budgetUsedPct',            87.0, $figures['budgetUsedPct']);

// Case 5: a brand-new account with no usage history yet.
echo "Case 5: new account, GHS 50 credit, GHS 100 lasts 14 days\n";
reseed();
signOutLocally();
$stamp = substr((string) time(), -6);
$response = call('auth/register.php', [
    'username'         => 'harness' . $stamp,
    'email'            => 'harness' . $stamp . '@powerwatch.test',
    'password'         => TEST_PASSWORD,
    'confirmPassword'  => TEST_PASSWORD,
    'role'             => 'student',
    'meterKwh'         => 1000,
    'openingCreditGhs' => 50,
    'usualTopUpGhs'    => 100,
    'usualTopUpDays'   => 14,
]);

if (($response['body']['ok'] ?? false) !== true) {
    fwrite(STDERR, "register.php refused the new account: {$response['raw']}\n");
    exit(1);
}

$figures = summary();
check('5', 'estimatedDaysRemaining', 7, $figures['estimatedDaysRemaining']);
check('5', 'daysBasedOn', 'your sign-up estimate', $figures['daysBasedOn']);

reseed(false); // leave the database exactly as the team expects it

$failed = report('Task 7.4 results');
echo "Database reseeded from seed.sql. The team's demo passwords are unchanged.\n";

exit($failed === 0 ? 0 : 1);
