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

$database = null;
try {
    $database = db();
    $householdId = startHouseholdWrite($database, $me['user_id']);
    $st = $database->prepare(
        'SELECT opening_credit_at
         FROM settings
         WHERE household_id = ?'
    );

    $st->execute([$householdId]);
    $settings = $st->fetch();

    if (!$settings) {
        $database->rollBack();
        fail('User settings not found.', 400);
    }

    $openingDate = substr($settings['opening_credit_at'] ?? '', 0, 10);

    if ($topupDate < $openingDate) {
        $database->rollBack();
        fail('Top-up date cannot be before your opening credit date.', 400, 'topupDate');
    }

    $st = $database->prepare(
        'INSERT INTO topups (user_id, household_id, amount, topup_date, note)
         VALUES (?, ?, ?, ?, ?)'
    );

    $st->execute([
        $me['user_id'],
        $householdId,
        $amountGhs,
        $topupDate,
        $note
    ]);

    $topUpId = (int) $database->lastInsertId();
    $database->commit();
} catch (HouseholdError $error) {
    householdRequestError($database, $error);
} catch (PDOException $error) {
    if ($database !== null && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('PowerWatch top-up: ' . $error->getMessage());
    fail('Could not save your top-up.', 500);
}

ok([
    'topUpId' => $topUpId,
    'amountGhs' => $amountGhs,
    'topupDate' => $topupDate
]);