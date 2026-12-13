<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Use POST.', 405);
}

$in = body();

$username = trim((string) ($in['username'] ?? ''));

// One message covers both the length and the allowed characters.
if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
    fail('Username must be 3 to 50 letters, numbers or underscores.', 400, 'username');
}

$email = email($in['email'] ?? null, 'email');

$password = $in['password'] ?? null;
$confirmPassword = $in['confirmPassword'] ?? null;

if (!is_string($password) || strlen($password) < 8) {
    fail('Password must be at least 8 characters.', 400, 'password');
}

if (!is_string($confirmPassword) || $password !== $confirmPassword) {
    fail("Passwords don't match.", 400, 'confirmPassword');
}

$role = $in['role'] ?? '';

if (!in_array($role, ['student', 'household_manager'], true)) {
    fail('Choose who this account is for.', 400, 'role');
}

$meterKwh = num($in['meterKwh'] ?? null, 'meterKwh', 0, 999999, 'Current meter reading');

$openingCreditGhs = twoDecimals(
    num($in['openingCreditGhs'] ?? null, 'openingCreditGhs', 0, 5000, 'Credit on your meter'),
    'openingCreditGhs',
    'Credit on your meter'
);

$usualTopUpGhs = twoDecimals(
    num($in['usualTopUpGhs'] ?? null, 'usualTopUpGhs', 1, 5000, 'Usual top-up'),
    'usualTopUpGhs',
    'Usual top-up'
);

$usualTopUpDays = num(
    $in['usualTopUpDays'] ?? null,
    'usualTopUpDays',
    1,
    90,
    'Days it usually lasts'
);

if ((int) $usualTopUpDays != $usualTopUpDays) {
    fail('Days it usually lasts must be a whole number.', 400, 'usualTopUpDays');
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo = db();

    $st = $pdo->prepare(
        'SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1'
    );
    $st->execute([$username, $email]);

    $existing = $st->fetch();

    if ($existing) {
        $st = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $st->execute([$username]);

        if ($st->fetch()) {
            fail('That username is taken. Try another.', 409, 'username');
        }

        fail('An account with this email already exists.', 409, 'email');
    }

    $pdo->beginTransaction();

    $st = $pdo->prepare(
        'INSERT INTO users (username, email, password_hash, role)
         VALUES (?, ?, ?, ?)'
    );

    $st->execute([
        $username,
        $email,
        $passwordHash,
        $role
    ]);

    $userId = (int) $pdo->lastInsertId();

    $st = $pdo->prepare(
        'INSERT INTO settings
         (user_id, tariff_per_kwh, monthly_budget, opening_credit,
          opening_credit_at, usual_topup_amount, usual_topup_days)
         VALUES (?, 1.2000, 250.00, ?, NOW(), ?, ?)'
    );

    $st->execute([
        $userId,
        $openingCreditGhs,
        $usualTopUpGhs,
        $usualTopUpDays
    ]);

    $st = $pdo->prepare(
        'INSERT INTO readings (user_id, kwh, reading_date, note)
         VALUES (?, ?, CURDATE(), ?)'
    );

    $st->execute([
        $userId,
        $meterKwh,
        'Starting reading'
    ]);

    $pdo->commit();

    signIn($userId, $username);

    ok([
        'userId' => $userId,
        'username' => $username
    ]);

} catch (PDOException $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('PowerWatch registration: ' . $e->getMessage());

    fail('Could not create your account. Please try again.', 500);
}