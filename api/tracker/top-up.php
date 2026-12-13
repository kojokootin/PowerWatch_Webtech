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

$amountGhs = num($in['amountGhs'] ?? null, 'amountGhs', 0.01, 2000, 'Amount');

$amountGhs = twoDecimals($in['amountGhs'] ?? null, 'amountGhs', 'Amount');

$topupDate = dateNotFuture($in['topupDate'] ?? '', 'topupDate', 'Top-up date');

$note = text($in['note'] ?? '', 'note', 0, 255, 'Note');

$st = db()->prepare(
    'SELECT opening_credit_at
     FROM settings
     WHERE user_id = ?'
);

$st->execute([$me['user_id']]);
$settings = $st->fetch();

if (!$settings) {
    fail('User settings not found.', 400);
}

$openingDate = substr($settings['opening_credit_at'], 0, 10);

if ($topupDate < $openingDate) {
    fail(
        'Date cannot be before you started tracking (' . date('j M Y', strtotime($openingDate)) . ').',
        400,
        'topupDate'
    );
}

$st = db()->prepare(
    'INSERT INTO topups (user_id, amount, topup_date, note)
     VALUES (?, ?, ?, ?)'
);

$st->execute([
    $me['user_id'],
    $amountGhs,
    $topupDate,
    $note
]);

ok([
    'topUpId' => (int) db()->lastInsertId(),
    'amountGhs' => $amountGhs,
    'topupDate' => $topupDate
]);