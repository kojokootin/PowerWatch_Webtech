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

$meterKwh = num($in['meterKwh'] ?? null, 'meterKwh', 0, 999999, 'Meter reading');
$readingDate = dateNotFuture($in['readingDate'] ?? '', 'readingDate', 'Reading date');

$note = text($in['note'] ?? '', 'note', 0, 255, 'Note');

$st = db()->prepare(
    'SELECT kwh, reading_date
     FROM readings
     WHERE user_id = ?
     ORDER BY reading_date DESC, id DESC
     LIMIT 1'
);

$st->execute([$me['user_id']]);
$last = $st->fetch();

if (!$last) {
    fail('No previous meter reading found.', 400);
}

if ($readingDate <= $last['reading_date']) {
    fail(
        'Date must be after your last reading (' . date('j M Y', strtotime($last['reading_date'])) . ').',
        400,
        'readingDate'
    );
}

if ($meterKwh <= (float) $last['kwh']) {
    fail(
        'Must be higher than your last reading (' . number_format((float) $last['kwh'], 2) . ' kWh). Meter totals only go up.',
        400,
        'meterKwh'
    );
}

$days = (new DateTime($last['reading_date']))
    ->diff(new DateTime($readingDate))
    ->days;

$usedSinceLastKwh = $meterKwh - (float) $last['kwh'];

if (($usedSinceLastKwh / $days) > 100) {
    fail('That is more than 100 kWh a day. Check the number.', 400, 'meterKwh');
}

$st = db()->prepare(
    'INSERT INTO readings (user_id, kwh, reading_date, note)
     VALUES (?, ?, ?, ?)'
);

$st->execute([
    $me['user_id'],
    $meterKwh,
    $readingDate,
    $note
]);

ok([
    'readingId' => (int) db()->lastInsertId(),
    'kwh' => $meterKwh,
    'readingDate' => $readingDate,
    'usedSinceLastKwh' => $usedSinceLastKwh,
    'days' => $days
]);