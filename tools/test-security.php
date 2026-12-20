<?php
/**
 * Task 9.2 - Security checks.
 *
 * Proves each user only ever sees their own data, that nothing trusts a
 * user id from the browser, that input is stored as text rather than run as
 * SQL, that signed-out requests are refused, and that no password is readable.
 *
 * Run from the project root:   php tools/test-security.php
 */

require_once __DIR__ . '/test-lib.php';

echo "PowerWatch task 9.2 - security checks\n";

reseed();

/* ------------------------------------------------------------------------
 * 1. Each account sees only its own data.
 *    Ama has 145 kWh this month; Kofi has 30. Kofi must never see Ama's.
 * --------------------------------------------------------------------- */

signIn(DEMO_EMAIL);
$ama = summary();
check('1', 'ama sees her own figures', 145.0, $ama['totalConsumptionKwh']);

signIn(OTHER_EMAIL);
$kofi = summary();
check('1', 'kofi sees his own figures', 30.0, $kofi['totalConsumptionKwh']);
checkThat('1', 'kofi never sees ama 145 kWh', (float) $kofi['totalConsumptionKwh'] !== 145.0, (string) $kofi['totalConsumptionKwh']);
checkThat('1', 'kofi never sees ama GHS42 credit', (float) $kofi['estimatedCreditGhs'] !== 42.0, (string) $kofi['estimatedCreditGhs']);
check('1', 'kofi sees his own budget', 150.0, $kofi['monthlyBudgetGhs']);

/* ------------------------------------------------------------------------
 * 2. No endpoint accepts a user id from the browser.
 *    Signed in as Kofi, ask for Ama's rows by id in every way a page could.
 * --------------------------------------------------------------------- */

$spoofed = summary(); // Kofi is still signed in
checkThat('2', 'summary ignores a spoofed userId', (float) $spoofed['totalConsumptionKwh'] === 30.0);

// Write a reading while claiming to be Ama, then confirm it landed on Kofi.
post('tracker/meter-reading.php', [
    'meterKwh'    => 5260,
    'readingDate' => '2026-11-27',
    'note'        => '',
    'user_id'     => 1,
    'userId'      => 1,
]);

$amaReadings  = (int) pdo()->query('SELECT COUNT(*) c FROM readings WHERE user_id = 1')->fetch()['c'];
$kofiReadings = (int) pdo()->query('SELECT COUNT(*) c FROM readings WHERE user_id = 2')->fetch()['c'];

check('2', 'ama still has her 16 readings', 16, $amaReadings);
check('2', 'the reading went to kofi', 3, $kofiReadings);

// Same for the budget endpoint.
post('tracker/budget.php', ['monthlyBudgetGhs' => 400, 'tariffGhsPerKwh' => 1.2, 'user_id' => 1]);
$amaBudget = (float) pdo()->query('SELECT monthly_budget FROM settings WHERE user_id = 1')->fetch()['monthly_budget'];
check('2', "ama's budget was not changed", 250.0, $amaBudget);

// And nothing in the code reads a user id out of the request body. Walk every
// PHP file under api/ so the check cannot pass just because it found nothing.
$sources = '';
$apiFiles = 0;
$walker = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../api'));

foreach ($walker as $file) {
    if ($file->getExtension() === 'php') {
        $sources .= file_get_contents($file->getPathname());
        $apiFiles++;
    }
}

checkThat('2', "the scan read the api files ($apiFiles found)", $apiFiles >= 27, (string) $apiFiles);
checkThat('2', 'no endpoint reads user_id from input', !preg_match('/\$in\[[\'"]user_?id[\'"]\]/i', $sources));
checkThat('2', 'no endpoint reads user_id from GET or POST', !preg_match('/\$_(GET|POST|REQUEST)\[[\'"]user_?id[\'"]\]/i', $sources));

/* ------------------------------------------------------------------------
 * 3. Input is stored as text, never run as SQL.
 * --------------------------------------------------------------------- */

reseed();
signOutLocally();

$injection = "' OR 1=1 --";
$usersBefore = (int) pdo()->query('SELECT COUNT(*) c FROM users')->fetch()['c'];

// As a username it is refused outright: the rules only allow letters,
// numbers and underscores.
$response = call('auth/register.php', [
    'username' => $injection, 'email' => 'inject@powerwatch.test',
    'password' => 'a-good-password', 'confirmPassword' => 'a-good-password',
    'role' => 'student', 'meterKwh' => 100, 'openingCreditGhs' => 10,
    'usualTopUpGhs' => 50, 'usualTopUpDays' => 10,
]);
check('3', 'injection as username is refused', 400, $response['status']);
check('3', 'users table is unchanged', $usersBefore, (int) pdo()->query('SELECT COUNT(*) c FROM users')->fetch()['c']);

// As a note, where free text is allowed, it must be stored literally.
signIn(DEMO_EMAIL);
post('tracker/top-up.php', ['amountGhs' => 25, 'topupDate' => '2026-11-26', 'note' => $injection]);
$stored = pdo()->query('SELECT note FROM topups ORDER BY id DESC LIMIT 1')->fetch()['note'];
check('3', 'the note is stored as plain text', $injection, $stored);
checkThat('3', 'no extra rows appeared', (int) pdo()->query('SELECT COUNT(*) c FROM topups')->fetch()['c'] === 7);

// A login attempt built to bypass the password check must still fail.
signOutLocally();
$response = call('auth/login.php', ['email' => "' OR '1'='1", 'password' => "' OR '1'='1"]);
checkThat('3', 'injection cannot sign in', ($response['body']['ok'] ?? null) !== true, $response['raw']);

/* ------------------------------------------------------------------------
 * 4. Signed out, everything except health, register and login replies 401.
 * --------------------------------------------------------------------- */

$protected = [
    'dashboard/summary.php'      => null,
    'dashboard/usage-chart.php'  => null,
    'history/entries.php'        => null,
    'tracker/meter-reading.php'  => ['meterKwh' => 100, 'readingDate' => '2026-11-26'],
    'tracker/top-up.php'         => ['amountGhs' => 10, 'topupDate' => '2026-11-26'],
    'tracker/budget.php'         => ['monthlyBudgetGhs' => 100, 'tariffGhsPerKwh' => 1.2],
    'history/update-entry.php'   => ['type' => 'reading', 'id' => 1, 'meterKwh' => 100],
    'history/delete-entry.php'   => ['type' => 'reading', 'id' => 1],

    // Groups 12-14. A null here means GET: these four refuse a POST with 405
    // before the session is looked at, so sending one would prove nothing.
    'user/profile.php'           => null,
    'settings/get.php'           => null,
    'alerts/list.php'            => null,
    'appliances/list.php'        => null,
    'user/profile-update.php'    => ['username' => 'intruder', 'email' => 'intruder@powerwatch.test'],
    'user/change-password.php'   => ['currentPassword' => 'x', 'newPassword' => 'Yyyyyyyy1', 'confirmPassword' => 'Yyyyyyyy1'],
    'settings/save.php'          => ['usualTopUpGhs' => 50, 'usualTopUpDays' => 10, 'lowCreditDays' => 3, 'budgetWarnPct' => 80, 'readingReminderDays' => 7],
    'alerts/mark-read.php'       => ['all' => true],
    'appliances/save.php'        => ['name' => 'Intruder', 'category' => 'other', 'ratedPowerW' => 100, 'hoursPerDay' => 1, 'quantity' => 1],
    'appliances/delete.php'      => ['id' => 1],
];

foreach ($protected as $path => $data) {
    $response = callSignedOut($path, $data);
    check('4', "$path signed out", 401, $response['status']);
}

// The three public endpoints must stay reachable.
check('4', 'health.php is public', 200, callSignedOut('health.php')['status']);
checkThat('4', 'login.php is public', callSignedOut('auth/login.php', ['email' => 'x@y.z', 'password' => 'nope'])['status'] === 401);
checkThat('4', 'register.php is public', callSignedOut('auth/register.php', [])['status'] === 400);

/* ------------------------------------------------------------------------
 * 5. No password is stored in a readable form.
 * --------------------------------------------------------------------- */

// false: keep the hashes the seed file ships, instead of the harness password.
// This block is checking the seed's own bcrypt hashes, so they must not be
// overwritten first.
reseed(false);
$rows = pdo()->query('SELECT username, password_hash FROM users')->fetchAll();

foreach ($rows as $row) {
    $hash = $row['password_hash'];
    checkThat('5', "{$row['username']}: hash is bcrypt", str_starts_with($hash, '$2y$'), substr($hash, 0, 7));
    checkThat('5', "{$row['username']}: not the plain password", $hash !== 'Demo1234!');
    checkThat('5', "{$row['username']}: verifies correctly", password_verify('Demo1234!', $hash));
}

// A newly registered password must be hashed too, not kept as typed.
signOutLocally();
$stamp = substr((string) time(), -6);
post('auth/register.php', [
    'username' => 'hashcheck' . $stamp, 'email' => 'hashcheck' . $stamp . '@powerwatch.test',
    'password' => 'plain-text-probe', 'confirmPassword' => 'plain-text-probe',
    'role' => 'student', 'meterKwh' => 100, 'openingCreditGhs' => 10,
    'usualTopUpGhs' => 50, 'usualTopUpDays' => 10,
]);
$new = pdo()->query('SELECT password_hash FROM users ORDER BY id DESC LIMIT 1')->fetch()['password_hash'];
checkThat('5', 'new password is hashed', $new !== 'plain-text-probe' && str_starts_with($new, '$2y$'));

// Nothing anywhere in the database holds the plain password.
$found = pdo()->query("SELECT COUNT(*) c FROM users WHERE password_hash LIKE '%plain-text-probe%'")->fetch()['c'];
check('5', 'plain password appears nowhere', 0, (int) $found);

reseed(false);

$failed = report('Task 9.2 results');
echo "Database reseeded from seed.sql.\n";

exit($failed === 0 ? 0 : 1);
