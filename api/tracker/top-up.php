<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$me = requireLogin();
$in = body();

num($in['amountGhs'] ?? null, 'amountGhs', 0.01, 2000, 'Top-up amount');
$amountGhs = twoDecimals($in['amountGhs'], 'amountGhs', 'Top-up amount');

$topupDate = dateNotFuture($in['topupDate'] ?? '', 'topupDate', 'Top-up date');

$note = text($in['note'] ?? '', 'note', 0, 255, 'Note');

try {
    $database = db();
    $st = $database->prepare(
        'SELECT opening_credit_at
         FROM settings
         WHERE user_id = ?'
    );

    $st->execute([$me['user_id']]);
    $settings = $st->fetch();

    if (!$settings) {
        fail('User settings not found.', 400);
    }

    $openingDate = substr($settings['opening_credit_at'] ?? '', 0, 10);

    if ($topupDate < $openingDate) {
        fail('Top-up date cannot be before your opening credit date.', 400, 'topupDate');
    }

    $st = $database->prepare(
        'INSERT INTO topups (user_id, amount, topup_date, note)
         VALUES (?, ?, ?, ?)'
    );

    $st->execute([
        $me['user_id'],
        $amountGhs,
        $topupDate,
        $note
    ]);

    $topUpId = (int) $database->lastInsertId();
} catch (PDOException $error) {
    error_log('PowerWatch top-up: ' . $error->getMessage());
    fail('Could not save your top-up.', 500);
}

ok([
    'topUpId' => $topUpId,
    'amountGhs' => $amountGhs,
    'topupDate' => $topupDate
]);