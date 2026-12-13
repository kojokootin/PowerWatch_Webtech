<?php
/**
 * Group 11 - history, edit/delete and the usage chart.
 *
 * Run from the project root:   php tools/test-history.php
 */

require_once __DIR__ . '/test-lib.php';

echo "PowerWatch group 11 - history and usage chart\n";

reseed();
signIn(DEMO_EMAIL);

/* ------------------------------------------------- 11.1 history/entries */

$data = call('history/entries.php')['body']['data'];
check('11.1', 'default month is where the data is', '2026-11', $data['month']);
check('11.1', 'November usedKwh', 145.0, $data['totals']['usedKwh']);
check('11.1', 'November costGhs', 174.00, $data['totals']['costGhs']);
check('11.1', 'November toppedUpGhs', 180.00, $data['totals']['toppedUpGhs']);

$types = array_count_values(array_column($data['entries'], 'type'));
check('11.1', 'November readings', 7, $types['reading'] ?? 0);
check('11.1', 'November top-ups', 2, $types['topup'] ?? 0);

$dates = array_column($data['entries'], 'date');
$sorted = $dates;
rsort($sorted);
checkThat('11.1', 'newest first', $dates === $sorted);
checkThat('11.1', 'every entry carries a source', !in_array(null, array_column($data['entries'], 'source'), true));

$data = call('history/entries.php?limit=5')['body']['data'];
check('11.1', 'limit=5 returns 5', 5, count($data['entries']));

$data = call('history/entries.php?month=2026-01')['body']['data'];
check('11.1', 'empty month has no entries', 0, count($data['entries']));
check('11.1', 'empty month totals are zero', 0.0, $data['totals']['usedKwh']);

foreach (['month=nope' => 'month', 'month=2026-13' => 'month', 'limit=0' => 'limit', 'limit=abc' => 'limit'] as $query => $field) {
    $response = call('history/entries.php?' . $query);
    check('11.1', "bad $query -> 400", 400, $response['status']);
    check('11.1', "bad $query -> field", $field, $response['field']);
}

check('11.1', 'signed out', 401, callSignedOut('history/entries.php')['status']);
check('11.1', 'POST refused', 405, call('history/entries.php', [])['status']);

/* --------------------------------------------- 11.3 dashboard/usage-chart */

signIn(DEMO_EMAIL);
$data = call('dashboard/usage-chart.php')['body']['data'];
check('11.3', 'default is 30 days', 30, count($data['days']));
check('11.3', 'window ends at the latest reading', '2026-11-25', $data['days'][29]['day']);
checkThat('11.3', 'oldest first', $data['days'][0]['day'] < $data['days'][29]['day']);

// A gap between readings is shared evenly, so those days are equal and non-zero.
$hotWeek = [];
foreach ($data['days'] as $point) {
    if ($point['day'] >= '2026-11-23' && $point['day'] <= '2026-11-25') {
        $hotWeek[] = $point['kwh'];
    }
}
check('11.3', 'the 23-25 Nov gap is shared evenly', 1, count(array_unique($hotWeek)));
checkThat('11.3', 'and is not zero', $hotWeek[0] > 0, (string) $hotWeek[0]);
checkThat('11.3', 'cost follows the tariff', abs($data['days'][29]['costGhs'] - $data['days'][29]['kwh'] * 1.2) < 0.01);

check('11.3', 'days=7 returns 7', 7, count(call('dashboard/usage-chart.php?days=7')['body']['data']['days']));

foreach (['days=1', 'days=200', 'days=abc'] as $query) {
    $response = call('dashboard/usage-chart.php?' . $query);
    check('11.3', "bad $query -> 400", 400, $response['status']);
    check('11.3', "bad $query -> field", 'days', $response['field']);
}

check('11.3', 'signed out', 401, callSignedOut('dashboard/usage-chart.php')['status']);

/* ------------------------------------------------- 11.2 edit and delete */

// Ama's newest reading is 18988 on 25 Nov; the one before is 18968 on 22 Nov.
$newest = (int) pdo()->query(
    'SELECT id FROM readings WHERE user_id = 1 ORDER BY reading_date DESC, id DESC LIMIT 1'
)->fetch()['id'];

// Below the reading before it must be refused - the tracker's own check.
$response = call('history/update-entry.php', [
    'type' => 'reading', 'id' => $newest, 'meterKwh' => 18000, 'readingDate' => '2026-11-25', 'note' => '',
]);
check('11.2', 'reading below the one before -> 400', 400, $response['status']);
check('11.2', 'reading below the one before -> field', 'meterKwh', $response['field']);

// A good edit goes through and changes the figures.
$response = call('history/update-entry.php', [
    'type' => 'reading', 'id' => $newest, 'meterKwh' => 18990, 'readingDate' => '2026-11-25', 'note' => 'Corrected',
]);
checkThat('11.2', 'a valid reading edit is saved', ($response['body']['ok'] ?? null) === true, $response['raw']);
check('11.2', 'the dashboard follows the edit', 147.0, summary()['totalConsumptionKwh']);

// Another user's row must look like it does not exist.
$kofiReading = (int) pdo()->query('SELECT id FROM readings WHERE user_id = 2 LIMIT 1')->fetch()['id'];
$response = call('history/update-entry.php', [
    'type' => 'reading', 'id' => $kofiReading, 'meterKwh' => 9999, 'readingDate' => '2026-11-25', 'note' => '',
]);
check('11.2', "another user's reading -> 404", 404, $response['status']);

$response = call('history/delete-entry.php', ['type' => 'reading', 'id' => $kofiReading]);
check('11.2', "another user's reading cannot be deleted", 404, $response['status']);
check('11.2', 'and it is still there', 2, (int) pdo()->query('SELECT COUNT(*) c FROM readings WHERE user_id = 2')->fetch()['c']);

// The starting reading is protected.
$oldest = (int) pdo()->query(
    'SELECT id FROM readings WHERE user_id = 1 ORDER BY reading_date ASC, id ASC LIMIT 1'
)->fetch()['id'];
$response = call('history/delete-entry.php', ['type' => 'reading', 'id' => $oldest]);
check('11.2', 'the first reading cannot be deleted', 400, $response['status']);

// A reader reading cannot be edited or deleted.
pdo()->exec("UPDATE readings SET source = 'reader' WHERE id = $newest");
$response = call('history/update-entry.php', [
    'type' => 'reading', 'id' => $newest, 'meterKwh' => 18991, 'readingDate' => '2026-11-25', 'note' => '',
]);
checkThat('11.2', 'a reader reading cannot be edited', str_contains((string) $response['error'], "can't be edited"), (string) $response['error']);
$response = call('history/delete-entry.php', ['type' => 'reading', 'id' => $newest]);
checkThat('11.2', 'a reader reading cannot be deleted', str_contains((string) $response['error'], "can't be deleted"), (string) $response['error']);
pdo()->exec("UPDATE readings SET source = 'manual' WHERE id = $newest");

// Top-ups: edit, then the rules, then delete.
$topUp = (int) pdo()->query('SELECT id FROM topups WHERE user_id = 1 ORDER BY id DESC LIMIT 1')->fetch()['id'];
$response = call('history/update-entry.php', [
    'type' => 'topup', 'id' => $topUp, 'amountGhs' => 120, 'topupDate' => '2026-11-20', 'note' => '',
]);
checkThat('11.2', 'a top-up edit is saved', ($response['body']['ok'] ?? null) === true, $response['raw']);
check('11.2', 'the amount really changed', 120.0, (float) pdo()->query("SELECT amount FROM topups WHERE id = $topUp")->fetch()['amount']);

$response = call('history/update-entry.php', [
    'type' => 'topup', 'id' => $topUp, 'amountGhs' => 120, 'topupDate' => '2026-01-01', 'note' => '',
]);
check('11.2', 'top-up before tracking -> field', 'topupDate', $response['field']);

$response = call('history/delete-entry.php', ['type' => 'topup', 'id' => $topUp]);
checkThat('11.2', 'a top-up can be deleted', ($response['body']['data']['deleted'] ?? null) === true, $response['raw']);
check('11.2', 'and it is gone', 5, (int) pdo()->query('SELECT COUNT(*) c FROM topups WHERE user_id = 1')->fetch()['c']);

// Bad shapes.
foreach ([['type' => 'nonsense', 'id' => 1], ['type' => 'reading', 'id' => 'abc'], ['type' => 'reading', 'id' => 999999]] as $bad) {
    $response = call('history/delete-entry.php', $bad);
    checkThat('11.2', 'bad input ' . json_encode($bad) . ' refused', $response['status'] >= 400, (string) $response['status']);
}

check('11.2', 'signed out update', 401, callSignedOut('history/update-entry.php', ['type' => 'reading', 'id' => 1])['status']);
check('11.2', 'signed out delete', 401, callSignedOut('history/delete-entry.php', ['type' => 'reading', 'id' => 1])['status']);
check('11.2', 'GET refused', 405, call('history/update-entry.php')['status']);

reseed(false);

$failed = report('Group 11 results');
echo "Database reseeded from seed.sql.\n";

exit($failed === 0 ? 0 : 1);
