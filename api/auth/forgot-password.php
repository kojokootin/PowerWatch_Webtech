<?php

require_once __DIR__ . '/../lib/recovery.php';

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$input = body();
$email = is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '';
if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    ok(['sent' => true]);
}

$transport = recoveryTransport();
if ($transport === null) {
    error_log('PowerWatch password reset: delivery is not configured.');
    ok(['sent' => true]);
}

$database = null;
try {
    $database = db();
    $database->beginTransaction();
    $account = $database->prepare('SELECT id, email FROM users WHERE email = ? FOR UPDATE');
    $account->execute([$email]);
    $user = $account->fetch();
    if ($user === false) {
        $database->rollBack();
        ok(['sent' => true]);
    }

    $last = $database->prepare('SELECT MAX(created_at) FROM password_resets WHERE user_id = ?');
    $last->execute([$user['id']]);
    $created = $last->fetchColumn();
    if ($created && $created > gmdate('Y-m-d H:i:s', time() - 60)) {
        $database->rollBack();
        ok(['sent' => true]);
    }

    $token = bin2hex(random_bytes(32));
    $insert = $database->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
    );
    $insert->execute([$user['id'], hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + 3600)]);
    $database->commit();

    if (!sendResetLink($transport, $user['email'], $token)) {
        error_log('PowerWatch password reset: delivery failed.');
    }
} catch (Exception $error) {
    if ($database !== null && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('PowerWatch password reset: ' . $error->getMessage());
}

ok(['sent' => true]);
