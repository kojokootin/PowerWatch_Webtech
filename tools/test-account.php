<?php
/**
 * Groups 12, 13 and 14 - profile, password, settings, alerts and appliances.
 *
 * Run with Apache and MySQL up:
 *   /Applications/XAMPP/xamppfiles/bin/php -f tools/test-account.php
 */

require_once __DIR__ . '/test-lib.php';

echo "PowerWatch groups 12-14 - account, alerts and appliances\n";
echo "Re-importing the schema and sample data...\n";
reseed();

/* ============================================================ 12.1 profile */

signIn(DEMO_EMAIL);

$profile = call('user/profile.php')['body']['data'] ?? [];

check('12.1', 'profile username', 'ama', $profile['username'] ?? null);
check('12.1', 'profile email', DEMO_EMAIL, $profile['email'] ?? null);
check('12.1', 'profile role', 'household_manager', $profile['role'] ?? null);
check('12.1', 'profile reading count', 16, $profile['readingCount'] ?? null);
check('12.1', 'profile top-up count', 6, $profile['topUpCount'] ?? null);
checkThat('12.1', 'memberSince is formatted like 25 Nov 2026',
    (bool) preg_match('/^\d{1,2} [A-Z][a-z]{2} \d{4}$/', (string) ($profile['memberSince'] ?? '')),
    (string) ($profile['memberSince'] ?? 'missing'));

$response = call('user/profile.php', ['username' => 'ama']);
check('12.1', 'profile refuses POST', 405, $response['status']);

/* --------------------------------------------------------- profile update */

$response = call('user/profile-update.php', ['username' => 'ama_new', 'email' => DEMO_EMAIL]);
check('12.1', 'rename succeeds', true, $response['body']['ok'] ?? null);
check('12.1', 'rename returns new name', 'ama_new', $response['body']['data']['username'] ?? null);
check('12.1', 'rename persisted', 'ama_new', call('user/profile.php')['body']['data']['username'] ?? null);

// The header greeting reads the session, so it must move with the account.
$response = call('user/profile-update.php', ['username' => 'ama', 'email' => DEMO_EMAIL]);
check('12.1', 'rename back succeeds', true, $response['body']['ok'] ?? null);

$response = call('user/profile-update.php', ['username' => 'kofi', 'email' => DEMO_EMAIL]);
check('12.1', 'username taken is refused', 409, $response['status']);
check('12.1', 'username taken names the field', 'username', $response['field']);

$response = call('user/profile-update.php', ['username' => 'ama', 'email' => OTHER_EMAIL]);
check('12.1', 'email taken is refused', 409, $response['status']);
check('12.1', 'email taken names the field', 'email', $response['field']);

$response = call('user/profile-update.php', ['username' => 'ab', 'email' => DEMO_EMAIL]);
check('12.1', 'short username is refused', 400, $response['status']);
check('12.1', 'short username names the field', 'username', $response['field']);

$response = call('user/profile-update.php', ['username' => 'bad name!', 'email' => DEMO_EMAIL]);
check('12.1', 'username with a space is refused', 400, $response['status']);

$response = call('user/profile-update.php', ['username' => 'ama', 'email' => 'not-an-email']);
check('12.1', 'bad email is refused', 400, $response['status']);
check('12.1', 'bad email names the field', 'email', $response['field']);

// Saving the form unchanged must not trip the "already taken" check.
$response = call('user/profile-update.php', ['username' => 'ama', 'email' => DEMO_EMAIL]);
check('12.1', 'saving unchanged values is allowed', true, $response['body']['ok'] ?? null);

/* =================================================== 12.2 change password */

$response = call('user/change-password.php', [
    'currentPassword' => 'WrongPass1!',
    'newPassword'     => 'Brand1234!',
    'confirmPassword' => 'Brand1234!',
]);
check('12.2', 'wrong current password is refused', 400, $response['status']);
check('12.2', 'wrong current names the field', 'currentPassword', $response['field']);

$response = call('user/change-password.php', [
    'currentPassword' => TEST_PASSWORD,
    'newPassword'     => 'short',
    'confirmPassword' => 'short',
]);
check('12.2', 'short new password is refused', 400, $response['status']);
check('12.2', 'short new password names the field', 'newPassword', $response['field']);

$response = call('user/change-password.php', [
    'currentPassword' => TEST_PASSWORD,
    'newPassword'     => 'Brand1234!',
    'confirmPassword' => 'Different1!',
]);
check('12.2', 'mismatched confirmation is refused', 400, $response['status']);
check('12.2', 'mismatch names the field', 'confirmPassword', $response['field']);

$response = call('user/change-password.php', [
    'currentPassword' => TEST_PASSWORD,
    'newPassword'     => TEST_PASSWORD,
    'confirmPassword' => TEST_PASSWORD,
]);
check('12.2', 'reusing the same password is refused', 400, $response['status']);
check('12.2', 'same password names the field', 'newPassword', $response['field']);

$response = call('user/change-password.php', [
    'currentPassword' => TEST_PASSWORD,
    'newPassword'     => 'Brand1234!',
    'confirmPassword' => 'Brand1234!',
]);
check('12.2', 'password change succeeds', true, $response['body']['ok'] ?? null);

// The real proof: the new one works and the old one does not.
signOutLocally();
$response = call('auth/login.php', ['email' => DEMO_EMAIL, 'password' => 'Brand1234!']);
check('12.2', 'new password signs in', true, $response['body']['ok'] ?? null);

signOutLocally();
$response = call('auth/login.php', ['email' => DEMO_EMAIL, 'password' => TEST_PASSWORD]);
checkThat('12.2', 'old password no longer signs in', ($response['body']['ok'] ?? null) !== true,
    'ok=' . var_export($response['body']['ok'] ?? null, true));

// Put the seeded hash back so the rest of the run uses the demo password.
reseed();
signIn(DEMO_EMAIL);

/* ========================================================= 12.3 settings */

$settings = call('settings/get.php')['body']['data'] ?? [];

check('12.3', 'settings tariff', 1.2, $settings['tariffGhsPerKwh'] ?? null);
check('12.3', 'settings budget', 250.0, $settings['monthlyBudgetGhs'] ?? null);
check('12.3', 'settings usual top-up', 100.0, $settings['usualTopUpGhs'] ?? null);
check('12.3', 'settings usual days', 14, $settings['usualTopUpDays'] ?? null);
check('12.3', 'default low credit days', 3, $settings['lowCreditDays'] ?? null);
check('12.3', 'default budget warn pct', 80, $settings['budgetWarnPct'] ?? null);
check('12.3', 'default reading reminder days', 7, $settings['readingReminderDays'] ?? null);
checkThat('12.3', 'settings does not leak emailAlerts',
    !array_key_exists('emailAlerts', $settings), implode(',', array_keys($settings)));

$good = [
    'usualTopUpGhs'       => 120.00,
    'usualTopUpDays'      => 20,
    'lowCreditDays'       => 5,
    'budgetWarnPct'       => 90,
    'readingReminderDays' => 10,
];

$response = call('settings/save.php', $good);
check('12.3', 'saving good settings succeeds', true, $response['body']['ok'] ?? null);

$settings = call('settings/get.php')['body']['data'] ?? [];
check('12.3', 'low credit days persisted', 5, $settings['lowCreditDays'] ?? null);
check('12.3', 'budget warn pct persisted', 90, $settings['budgetWarnPct'] ?? null);
check('12.3', 'reading reminder persisted', 10, $settings['readingReminderDays'] ?? null);
check('12.3', 'usual top-up persisted', 120.0, $settings['usualTopUpGhs'] ?? null);

// Each range matches a CHECK constraint, so a value the database would reject
// has to be refused here first, with the field named.
$outOfRange = [
    ['lowCreditDays', 0], ['lowCreditDays', 15],
    ['budgetWarnPct', 49], ['budgetWarnPct', 101],
    ['readingReminderDays', 0], ['readingReminderDays', 31],
];

foreach ($outOfRange as [$field, $value]) {
    $response = call('settings/save.php', [$field => $value] + $good);
    check('12.3', "$field = $value is refused", 400, $response['status']);
    check('12.3', "$field = $value names the field", $field, $response['field']);
}

$atTheEdges = [
    ['lowCreditDays', 1], ['lowCreditDays', 14],
    ['budgetWarnPct', 50], ['budgetWarnPct', 100],
    ['readingReminderDays', 1], ['readingReminderDays', 30],
];

foreach ($atTheEdges as [$field, $value]) {
    $response = call('settings/save.php', [$field => $value] + $good);
    check('12.3', "$field = $value is allowed", true, $response['body']['ok'] ?? null);
}

$response = call('settings/save.php', ['lowCreditDays' => 2.5] + $good);
check('12.3', 'fractional low credit days is refused', 400, $response['status']);

/* ============================================================= 13 alerts */

reseed();
signIn(DEMO_EMAIL);

// The newest reading is 25 Nov 2026 and the reminder is 7 days, so loading the
// dashboard today must raise no_reading. Low credit depends on the figures, so
// read them rather than assume.
$before = pdo()->query('SELECT COUNT(*) AS total FROM alerts WHERE user_id = 1')->fetch()['total'];
check('13.1', 'no alerts before the first dashboard load', 0, (int) $before);

$figures = summary();

$rows = pdo()->query('SELECT type, message, is_read FROM alerts WHERE user_id = 1 ORDER BY id')->fetchAll();
$types = array_column($rows, 'type');

checkThat('13.1', 'dashboard raised the no-reading alert', in_array('no_reading', $types, true),
    implode(',', $types) ?: 'none');

$daysLeft = $figures['estimatedDaysRemaining'] ?? null;
$expectLowCredit = $daysLeft !== null && $daysLeft <= 3;
checkThat('13.1', 'low credit matches the figures (daysLeft ' . var_export($daysLeft, true) . ')',
    in_array('low_credit', $types, true) === $expectLowCredit, implode(',', $types) ?: 'none');

$pct = $figures['budgetUsedPct'] ?? null;
$expectBudget = $pct === null ? null : ($pct >= 100 ? 'budget_100' : ($pct >= 80 ? 'budget_80' : null));
checkThat('13.1', 'budget alert matches budgetUsedPct (' . var_export($pct, true) . ')',
    $expectBudget === null
        ? !in_array('budget_80', $types, true) && !in_array('budget_100', $types, true)
        : in_array($expectBudget, $types, true),
    implode(',', $types) ?: 'none');

checkThat('13.1', 'no alert type fires twice', count($types) === count(array_unique($types)),
    implode(',', $types));
checkThat('13.1', 'new alerts start unread',
    array_sum(array_map(static fn ($r) => (int) $r['is_read'], $rows)) === 0, 'some were read');

// A standing condition must not pile up one alert per page load.
$countAfterOne = count($rows);
summary();
summary();
$countAfterThree = (int) pdo()->query('SELECT COUNT(*) AS total FROM alerts WHERE user_id = 1')->fetch()['total'];
check('13.1', 'three dashboard loads raise the same alerts once', $countAfterOne, $countAfterThree);

/* ------------------------------------------------------------------------
 * The run above only proves the rules stay quiet: with daysLeft 6 against a
 * limit of 3, and 69.6% against 80%, neither condition is true. So force each
 * one and watch it fire, or three of the four rules would be untested.
 * --------------------------------------------------------------------- */

/** Clear this user's alerts, so the once-a-day rule does not hide the next one. */
function clearAlerts(int $userId = 1): void
{
    pdo()->prepare('DELETE FROM alerts WHERE user_id = ?')->execute([$userId]);
}

/** Load the dashboard and report which alert types it raised. */
function raisedTypes(int $userId = 1): array
{
    summary();

    $rows = pdo()->prepare('SELECT DISTINCT type FROM alerts WHERE user_id = ?');
    $rows->execute([$userId]);

    return array_column($rows->fetchAll(), 'type');
}

const CEDI = "GH\u{20B5}";

// Low credit: daysLeft is 6, so a limit of 14 must trip it and 5 must not.
clearAlerts();
post('settings/save.php', [
    'usualTopUpGhs' => 100, 'usualTopUpDays' => 14,
    'lowCreditDays' => 14, 'budgetWarnPct' => 100, 'readingReminderDays' => 30,
]);
$types = raisedTypes();
checkThat('13.1', 'low credit fires when the limit is above daysLeft',
    in_array('low_credit', $types, true), implode(',', $types) ?: 'none');

$message = pdo()->query("SELECT message FROM alerts WHERE user_id = 1 AND type = 'low_credit'")->fetch()['message'] ?? '';
checkThat('13.1', 'low credit message names the days and the cedi amount',
    str_contains($message, '6 days') && str_contains($message, CEDI), $message);

clearAlerts();
post('settings/save.php', [
    'usualTopUpGhs' => 100, 'usualTopUpDays' => 14,
    'lowCreditDays' => 5, 'budgetWarnPct' => 100, 'readingReminderDays' => 30,
]);
$types = raisedTypes();
checkThat('13.1', 'low credit stays quiet when the limit is below daysLeft',
    !in_array('low_credit', $types, true), implode(',', $types) ?: 'none');

// Budget: 69.6% of the budget is used, so a 50% warning level must trip.
clearAlerts();
post('settings/save.php', [
    'usualTopUpGhs' => 100, 'usualTopUpDays' => 14,
    'lowCreditDays' => 1, 'budgetWarnPct' => 50, 'readingReminderDays' => 30,
]);
$types = raisedTypes();
checkThat('13.1', 'budget_80 fires at 69.6% against a 50% level',
    in_array('budget_80', $types, true), implode(',', $types) ?: 'none');
checkThat('13.1', 'budget_100 does not also fire',
    !in_array('budget_100', $types, true), implode(',', $types));

$message = pdo()->query("SELECT message FROM alerts WHERE user_id = 1 AND type = 'budget_80'")->fetch()['message'] ?? '';
checkThat('13.1', 'budget message renders the cedi sign, not an escape',
    str_contains($message, CEDI) && !str_contains($message, 'u{20B5}'), $message);

// Over budget: drop the budget until this month's cost passes it.
clearAlerts();
$monthCost = summary()['monthCostGhs'];
post('tracker/budget.php', ['monthlyBudgetGhs' => round($monthCost / 2, 2), 'tariffGhsPerKwh' => 1.2]);
clearAlerts();
$types = raisedTypes();
checkThat('13.1', 'budget_100 fires once the budget is passed',
    in_array('budget_100', $types, true), implode(',', $types) ?: 'none');
checkThat('13.1', 'budget_80 gives way to budget_100',
    !in_array('budget_80', $types, true), implode(',', $types));

// No reading: check against the real gap to the newest reading, rather than
// hardcoding a number that rots as the demo data ages.
$lastDay = pdo()->query('SELECT MAX(reading_date) AS day FROM readings WHERE user_id = 1')->fetch()['day'];
$gap = (int) (new DateTime($lastDay))->diff(new DateTime('today'))->format('%r%a');

clearAlerts();
post('settings/save.php', [
    'usualTopUpGhs' => 100, 'usualTopUpDays' => 14,
    'lowCreditDays' => 1, 'budgetWarnPct' => 100, 'readingReminderDays' => min(30, max(1, $gap)),
]);
$types = raisedTypes();
checkThat('13.1', "no_reading fires at the gap itself ($gap days)",
    in_array('no_reading', $types, true), implode(',', $types) ?: 'none');

if ($gap < 30) {
    clearAlerts();
    post('settings/save.php', [
        'usualTopUpGhs' => 100, 'usualTopUpDays' => 14,
        'lowCreditDays' => 1, 'budgetWarnPct' => 100, 'readingReminderDays' => $gap + 1,
    ]);
    $types = raisedTypes();
    checkThat('13.1', 'no_reading stays quiet one day short of the limit',
        !in_array('no_reading', $types, true), implode(',', $types) ?: 'none');
}

// Dropped feature: nothing may try to send mail.
// "mail(" is a substring of "email(", so this needs a word boundary or every
// file that validates an address would look like a mail sender.
$mailCalls = shell_exec(
    'grep -rlnE "(^|[^A-Za-z_])mail\\(" ' . escapeshellarg(dirname(__DIR__) . '/api/alerts') . ' ' . escapeshellarg(dirname(__DIR__) . '/api/lib/alerts.php') . ' 2>/dev/null'
);
checkThat('13.3', 'alerts do not send email', $mailCalls === null || trim($mailCalls) === '',
    'found in: ' . trim((string) $mailCalls));

/* ------------------------------------------------------------ 13.2 list */

$list = call('alerts/list.php')['body']['data'] ?? [];

check('13.2', 'unread count matches the rows', $countAfterOne, $list['unreadCount'] ?? null);
check('13.2', 'list returns every alert', $countAfterOne, count($list['alerts'] ?? []));
check('13.2', 'summary reports the same unread count', $countAfterOne, summary()['unreadAlerts'] ?? null);

$first = $list['alerts'][0] ?? [];
checkThat('13.2', 'alert has a message', ($first['message'] ?? '') !== '', 'empty');
checkThat('13.2', 'alert date is formatted', (bool) preg_match('/^\d{1,2} [A-Z][a-z]{2} \d{4}$/', (string) ($first['date'] ?? '')),
    (string) ($first['date'] ?? 'missing'));
check('13.2', 'alert starts unread', false, $first['isRead'] ?? null);

$response = call('alerts/mark-read.php', ['id' => $first['id']]);
check('13.2', 'marking one read succeeds', true, $response['body']['ok'] ?? null);
check('13.2', 'marked one', 1, $response['body']['data']['marked'] ?? null);
check('13.2', 'unread count drops by one', $countAfterOne - 1, $response['body']['data']['unreadCount'] ?? null);

check('13.2', 'unread filter hides the read one', $countAfterOne - 1,
    count(call('alerts/list.php?unread=1')['body']['data']['alerts'] ?? []));
check('13.2', 'full list still shows it', $countAfterOne,
    count(call('alerts/list.php')['body']['data']['alerts'] ?? []));

$response = call('alerts/mark-read.php', ['all' => true]);
check('13.2', 'marking all read succeeds', true, $response['body']['ok'] ?? null);
check('13.2', 'nothing left unread', 0, $response['body']['data']['unreadCount'] ?? null);

$response = call('alerts/mark-read.php', ['id' => 999999]);
check('13.2', 'unknown alert id is a 404', 404, $response['status']);

$response = call('alerts/mark-read.php', []);
check('13.2', 'no id and no all is refused', 400, $response['status']);

$response = call('alerts/list.php?limit=0');
check('13.2', 'limit 0 is refused', 400, $response['status']);
$response = call('alerts/list.php?limit=abc');
check('13.2', 'non-numeric limit is refused', 400, $response['status']);
check('13.2', 'limit 1 returns one alert', 1,
    count(call('alerts/list.php?limit=1')['body']['data']['alerts'] ?? []));

// Another account must not be able to touch these rows.
$mine = (int) pdo()->query('SELECT id FROM alerts WHERE user_id = 1 ORDER BY id LIMIT 1')->fetch()['id'];
signIn(OTHER_EMAIL);
$response = call('alerts/mark-read.php', ['id' => $mine]);
check('13.2', "another user's alert is a 404", 404, $response['status']);
check('13.2', "another user's list is empty", 0, count(call('alerts/list.php')['body']['data']['alerts'] ?? []));

/* ======================================================== 14.1 appliances */

reseed();
signIn(DEMO_EMAIL);

$data = call('appliances/list.php')['body']['data'] ?? [];
$appliances = $data['appliances'] ?? [];

check('14.1', 'three seeded appliances', 3, count($appliances));
check('14.1', 'biggest user is first', 'Fridge', $appliances[0]['name'] ?? null);

// 150 W x 24 h x 1 / 1000 = 3.6 kWh a day, at GH1.20 = GH4.32
check('14.1', 'fridge kWh a day', 3.6, $appliances[0]['kwhPerDay'] ?? null);
check('14.1', 'fridge cost a day', 4.32, $appliances[0]['costPerDayGhs'] ?? null);
check('14.1', 'fridge cost a month', 129.6, $appliances[0]['costPerMonthGhs'] ?? null);

// Fans: 75 x 8 x 3 / 1000 = 1.8. Bulbs: 9 x 5 x 6 / 1000 = 0.27. Total 5.67.
check('14.1', 'total kWh a day', 5.67, $data['totalKwhPerDay'] ?? null);
check('14.1', 'total cost a month', 204.12, $data['totalPerMonthGhs'] ?? null);
check('14.1', 'fridge share of the estimate', 63.5, $appliances[0]['sharePct'] ?? null);
checkThat('14.1', 'shares add up to about 100',
    abs(array_sum(array_column($appliances, 'sharePct')) - 100) < 0.2,
    (string) array_sum(array_column($appliances, 'sharePct')));

$response = call('appliances/save.php', [
    'name' => 'Kettle', 'category' => 'cooking',
    'ratedPowerW' => 2000, 'hoursPerDay' => 0.5, 'quantity' => 1,
]);
check('14.1', 'adding an appliance succeeds', true, $response['body']['ok'] ?? null);
check('14.1', 'new appliance is flagged created', true, $response['body']['data']['created'] ?? null);
check('14.1', 'kettle kWh a day', 1.0, $response['body']['data']['kwhPerDay'] ?? null);

$kettleId = (int) ($response['body']['data']['id'] ?? 0);
check('14.1', 'list now has four', 4, count(call('appliances/list.php')['body']['data']['appliances'] ?? []));

$response = call('appliances/save.php', [
    'id' => $kettleId, 'name' => 'Electric kettle', 'category' => 'cooking',
    'ratedPowerW' => 2000, 'hoursPerDay' => 1.0, 'quantity' => 1,
]);
check('14.1', 'editing an appliance succeeds', true, $response['body']['ok'] ?? null);
check('14.1', 'edit is not flagged created', false, $response['body']['data']['created'] ?? null);
check('14.1', 'edited kWh a day', 2.0, $response['body']['data']['kwhPerDay'] ?? null);
check('14.1', 'edit did not add a row', 4, count(call('appliances/list.php')['body']['data']['appliances'] ?? []));

$bad = [
    ['ratedPowerW', 0, 'ratedPowerW'],
    ['ratedPowerW', 10001, 'ratedPowerW'],
    ['ratedPowerW', 12.5, 'ratedPowerW'],
    ['hoursPerDay', 25, 'hoursPerDay'],
    ['hoursPerDay', 1.25, 'hoursPerDay'],
    ['quantity', 0, 'quantity'],
    ['quantity', 51, 'quantity'],
    ['quantity', 1.5, 'quantity'],
];

$valid = ['name' => 'Test', 'category' => 'other', 'ratedPowerW' => 100, 'hoursPerDay' => 2.0, 'quantity' => 1];

foreach ($bad as [$field, $value, $expectField]) {
    $response = call('appliances/save.php', [$field => $value] + $valid);
    check('14.1', "$field = $value is refused", 400, $response['status']);
    check('14.1', "$field = $value names the field", $expectField, $response['field']);
}

$response = call('appliances/save.php', ['category' => 'spaceship'] + $valid);
check('14.1', 'unknown category is refused', 400, $response['status']);
check('14.1', 'unknown category names the field', 'category', $response['field']);

$response = call('appliances/save.php', ['name' => 'X'] + $valid);
check('14.1', 'one-letter name is refused', 400, $response['status']);

$response = call('appliances/save.php', ['id' => 999999] + $valid);
check('14.1', 'editing an unknown id is a 404', 404, $response['status']);

// Another account's appliance must be invisible, not editable.
signIn(OTHER_EMAIL);
$response = call('appliances/save.php', ['id' => $kettleId] + $valid);
check('14.1', "editing another user's appliance is a 404", 404, $response['status']);
$response = call('appliances/delete.php', ['id' => $kettleId]);
check('14.1', "deleting another user's appliance is a 404", 404, $response['status']);
check('14.1', "another user's list is empty", 0,
    count(call('appliances/list.php')['body']['data']['appliances'] ?? []));

signIn(DEMO_EMAIL);
checkThat('14.1', "the other account's attempts changed nothing",
    count(call('appliances/list.php')['body']['data']['appliances'] ?? []) === 4, 'row count moved');

$response = call('appliances/delete.php', ['id' => $kettleId]);
check('14.1', 'deleting succeeds', true, $response['body']['ok'] ?? null);
check('14.1', 'list is back to three', 3, count(call('appliances/list.php')['body']['data']['appliances'] ?? []));

$response = call('appliances/delete.php', ['id' => $kettleId]);
check('14.1', 'deleting twice is a 404', 404, $response['status']);

$response = call('appliances/delete.php', []);
check('14.1', 'delete with no id is refused', 400, $response['status']);

/* ------------------------------------------------------------- the cap */

for ($i = 0; $i < 17; $i++) {
    post('appliances/save.php', ['name' => "Filler $i"] + $valid);
}

check('14.1', 'cap allows 20', 20, count(call('appliances/list.php')['body']['data']['appliances'] ?? []));
$response = call('appliances/save.php', ['name' => 'One too many'] + $valid);
check('14.1', 'the 21st is refused', 400, $response['status']);

/* ------------------------------------------------- signed out everywhere */

signOutLocally();

// These answer GET. A signed-out POST to one is refused as 405 before the
// session is ever looked at, so each has to be asked the way the front end
// asks it, or the check would prove nothing.
$protectedGet = ['user/profile.php', 'settings/get.php', 'alerts/list.php', 'appliances/list.php'];

$protectedPost = [
    'user/profile-update.php', 'user/change-password.php', 'settings/save.php',
    'alerts/mark-read.php', 'appliances/save.php', 'appliances/delete.php',
];

foreach ($protectedGet as $path) {
    check('sec', "signed out: GET $path", 401, callSignedOut($path)['status']);
}

foreach ($protectedPost as $path) {
    check('sec', "signed out: POST $path", 401, callSignedOut($path, ['id' => 1])['status']);
}

echo "\nRestoring the sample data...\n";
reseed();

exit(report('Groups 12-14 results') === 0 ? 0 : 1);
