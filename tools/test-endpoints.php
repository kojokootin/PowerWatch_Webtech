<?php
/**
 * Task 9.1 - Test every endpoint, good and bad input.
 *
 * One good request and at least two bad ones for each of the 8 prototype
 * endpoints. Checks the HTTP status, the ok flag, and the `field` the error is
 * attached to, because the front end puts the message under that input.
 *
 * Run from the project root:   php tools/test-endpoints.php
 */

require_once __DIR__ . '/test-lib.php';

/** Assert the status code and, when given, which field the error names. */
function expectFail(string $group, string $label, array $response, int $status, ?string $field = null): void
{
    checkThat($group, "$label -> $status", $response['status'] === $status, (string) $response['status']);

    if ($field !== null) {
        check($group, "$label -> field", $field, $response['field']);
    }

    checkThat($group, "$label -> ok:false", ($response['body']['ok'] ?? null) === false, var_export($response['body']['ok'] ?? null, true));
}

echo "PowerWatch task 9.1 - endpoint tests\n";

reseed();

/* ------------------------------------------------------- 1. health.php */

$response = call('health.php');
checkThat('health', 'good: GET returns connected', ($response['body']['db'] ?? null) === 'connected', $response['raw']);
check('health', 'good: status', 200, $response['status']);

/* --------------------------------------------------- 2. auth/login.php */

signOutLocally();
$response = call('auth/login.php', ['email' => DEMO_EMAIL, 'password' => TEST_PASSWORD]);
checkThat('login', 'good: demo account signs in', ($response['body']['ok'] ?? null) === true, $response['raw']);

$response = call('auth/login.php', ['email' => DEMO_EMAIL, 'password' => 'wrong-password']);
expectFail('login', 'bad: wrong password', $response, 401);
check('login', 'bad: wrong password message', 'Email or password is incorrect.', $response['error']);

$response = call('auth/login.php', ['email' => 'not-an-email', 'password' => 'x']);
expectFail('login', 'bad: malformed email', $response, 400);

$response = call('auth/login.php', ['email' => 'nobody@powerwatch.test', 'password' => 'whatever1']);
expectFail('login', 'bad: unknown email', $response, 401);
check('login', 'bad: unknown email says the same thing', 'Email or password is incorrect.', $response['error']);

$response = call('auth/login.php'); // GET
expectFail('login', 'bad: GET not allowed', $response, 405);

/* ----------------------------------------------- 3. dashboard/summary.php */

signIn(DEMO_EMAIL);
$response = call('dashboard/summary.php');
checkThat('summary', 'good: returns figures', ($response['body']['data']['totalConsumptionKwh'] ?? null) !== null, $response['raw']);
checkThat('summary', 'good: floats are clean JSON', str_contains($response['raw'], '69.6') && !str_contains($response['raw'], '69.5999999'), 'float expansion present');

$response = call('dashboard/summary.php', ['anything' => 1]); // POST
expectFail('summary', 'bad: POST not allowed', $response, 405);

$response = callSignedOut('dashboard/summary.php');
expectFail('summary', 'bad: signed out', $response, 401);

/* ------------------------------------------ 4. tracker/meter-reading.php */

signIn(DEMO_EMAIL);
$response = call('tracker/meter-reading.php', ['meterKwh' => 19010, 'readingDate' => '2026-11-27', 'note' => 'Test']);
checkThat('reading', 'good: accepted', ($response['body']['ok'] ?? null) === true, $response['raw']);
check('reading', 'good: usedSinceLastKwh', 22.0, $response['body']['data']['usedSinceLastKwh'] ?? null);

$response = call('tracker/meter-reading.php', ['meterKwh' => 100, 'readingDate' => '2026-11-28', 'note' => '']);
expectFail('reading', 'bad: lower than last reading', $response, 400, 'meterKwh');

$response = call('tracker/meter-reading.php', ['meterKwh' => 19020, 'readingDate' => '2026-11-20', 'note' => '']);
expectFail('reading', 'bad: date before last reading', $response, 400, 'readingDate');

$response = call('tracker/meter-reading.php', ['meterKwh' => 19020, 'readingDate' => '2099-01-01', 'note' => '']);
expectFail('reading', 'bad: future date', $response, 400, 'readingDate');

$response = call('tracker/meter-reading.php', ['meterKwh' => 'abc', 'readingDate' => '2026-11-28', 'note' => '']);
expectFail('reading', 'bad: not a number', $response, 400, 'meterKwh');

$response = call('tracker/meter-reading.php', ['meterKwh' => 99999, 'readingDate' => '2026-11-28', 'note' => '']);
expectFail('reading', 'bad: over 100 kWh a day', $response, 400, 'meterKwh');

$response = callSignedOut('tracker/meter-reading.php', ['meterKwh' => 19100, 'readingDate' => '2026-11-29']);
expectFail('reading', 'bad: signed out', $response, 401);

/* ------------------------------------------------ 5. tracker/top-up.php */

reseed();
signIn(DEMO_EMAIL);
$response = call('tracker/top-up.php', ['amountGhs' => 50, 'topupDate' => '2026-11-26', 'note' => 'Test']);
checkThat('top-up', 'good: accepted', ($response['body']['ok'] ?? null) === true, $response['raw']);

$response = call('tracker/top-up.php', ['amountGhs' => 0, 'topupDate' => '2026-11-26', 'note' => '']);
expectFail('top-up', 'bad: zero amount', $response, 400, 'amountGhs');

$response = call('tracker/top-up.php', ['amountGhs' => -20, 'topupDate' => '2026-11-26', 'note' => '']);
expectFail('top-up', 'bad: negative amount', $response, 400, 'amountGhs');

$response = call('tracker/top-up.php', ['amountGhs' => 50, 'topupDate' => '2099-01-01', 'note' => '']);
expectFail('top-up', 'bad: future date', $response, 400, 'topupDate');

$response = call('tracker/top-up.php', ['amountGhs' => 50, 'topupDate' => '2026-01-01', 'note' => '']);
expectFail('top-up', 'bad: before opening credit date', $response, 400, 'topupDate');

$response = call('tracker/top-up.php', ['amountGhs' => 10.555, 'topupDate' => '2026-11-26', 'note' => '']);
expectFail('top-up', 'bad: 3 decimal places', $response, 400, 'amountGhs');

/* ------------------------------------------------ 6. tracker/budget.php */

$response = call('tracker/budget.php', ['monthlyBudgetGhs' => 300, 'tariffGhsPerKwh' => 1.35]);
checkThat('budget', 'good: accepted', ($response['body']['ok'] ?? null) === true, $response['raw']);
check('budget', 'good: echoes tariff', 1.35, $response['body']['data']['tariffGhsPerKwh'] ?? null);

$response = call('tracker/budget.php', ['monthlyBudgetGhs' => 1, 'tariffGhsPerKwh' => 1.35]);
expectFail('budget', 'bad: budget below 10', $response, 400, 'monthlyBudgetGhs');

$response = call('tracker/budget.php', ['monthlyBudgetGhs' => 300, 'tariffGhsPerKwh' => 99]);
expectFail('budget', 'bad: tariff above 10', $response, 400, 'tariffGhsPerKwh');

$response = call('tracker/budget.php', ['monthlyBudgetGhs' => 300]);
expectFail('budget', 'bad: tariff missing', $response, 400, 'tariffGhsPerKwh');

/* --------------------------------------------------- 7. auth/logout.php */

$response = call('auth/logout.php', []);
check('logout', 'good: status', 200, $response['status']);
checkThat('logout', 'good: returns JSON, not an empty 500', ($response['body']['ok'] ?? null) === true, $response['raw']);

$response = call('dashboard/summary.php');
expectFail('logout', 'good: session is really gone', $response, 401);

$response = callSignedOut('auth/logout.php'); // GET
checkThat('logout', 'bad: GET not allowed', $response['status'] === 405, (string) $response['status']);

/* ------------------------------------------------- 8. auth/register.php */

reseed();
signOutLocally();
$stamp = substr((string) time(), -6);
$goodAccount = [
    'username'         => 'tester' . $stamp,
    'email'            => 'tester' . $stamp . '@powerwatch.test',
    'password'         => 'a-good-password',
    'confirmPassword'  => 'a-good-password',
    'role'             => 'student',
    'meterKwh'         => 4200,
    'openingCreditGhs' => 40,
    'usualTopUpGhs'    => 80,
    'usualTopUpDays'   => 10,
];

$response = call('auth/register.php', $goodAccount);
checkThat('register', 'good: account created', ($response['body']['ok'] ?? null) === true, $response['raw']);
checkThat('register', 'good: signed in straight away', (call('dashboard/summary.php')['body']['ok'] ?? null) === true);

signOutLocally();

// Each duplicate test changes only the field under test, so the other field is
// always free and the endpoint has to name the right one.
$response = call('auth/register.php', ['username' => 'fresh' . $stamp, 'email' => DEMO_EMAIL] + $goodAccount);
expectFail('register', 'bad: email already taken', $response, 409, 'email');

$response = call('auth/register.php', ['username' => 'ama', 'email' => 'fresh' . $stamp . '@powerwatch.test'] + $goodAccount);
expectFail('register', 'bad: username already taken', $response, 409, 'username');

$response = call('auth/register.php', ['password' => 'short', 'confirmPassword' => 'short'] + $goodAccount);
expectFail('register', 'bad: password under 8 characters', $response, 400, 'password');

$response = call('auth/register.php', ['confirmPassword' => 'something-else'] + $goodAccount);
expectFail('register', 'bad: passwords do not match', $response, 400, 'confirmPassword');

$response = call('auth/register.php', ['role' => 'admin'] + $goodAccount);
expectFail('register', 'bad: invalid role', $response, 400, 'role');

$response = call('auth/register.php', ['username' => 'has spaces'] + $goodAccount);
expectFail('register', 'bad: username with spaces', $response, 400, 'username');

$response = call('auth/register.php', ['email' => 'nope'] + $goodAccount);
expectFail('register', 'bad: malformed email', $response, 400, 'email');

$response = call('auth/register.php', ['usualTopUpDays' => 2.5] + $goodAccount);
expectFail('register', 'bad: fractional top-up days', $response, 400, 'usualTopUpDays');

/* ------------------------------------------------------- malformed body */

signIn(DEMO_EMAIL);
$response = call('tracker/budget.php', null, 'this is not json');
expectFail('body', 'bad: body is not JSON', $response, 400);

reseed(false);

$failed = report('Task 9.1 results');
echo "Database reseeded from seed.sql.\n";

exit($failed === 0 ? 0 : 1);
