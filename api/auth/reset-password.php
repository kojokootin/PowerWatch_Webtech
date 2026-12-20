<?php

require_once __DIR__ . '/../lib/recovery.php';

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$input = body();
$token = $input['token'] ?? null;
$invalidLink = 'This reset link is invalid, expired, or already used.';
if (!is_string($token) || !preg_match('/\A[0-9a-f]{64}\z/', $token)) {
    fail($invalidLink, 400, 'token');
}
$password = resetPasswordInput($input);
$digest = hash('sha256', $token);

$database = null;
try {
    $database = db();
    $lookup = $database->prepare('SELECT user_id FROM password_resets WHERE token_hash = ?');
    $lookup->execute([$digest]);
    $userId = $lookup->fetchColumn();
    if ($userId === false) {
        fail($invalidLink, 400, 'token');
    }

    $database->beginTransaction();
    $lock = $database->prepare('SELECT email FROM users WHERE id = ? FOR UPDATE');
    $lock->execute([$userId]);
    $email = $lock->fetchColumn();
    if ($email === false) {
        $database->rollBack();
        fail($invalidLink, 400, 'token');
    }

    $now = gmdate('Y-m-d H:i:s');
    $consume = $database->prepare(
        'UPDATE password_resets SET used_at = ? WHERE token_hash = ? AND user_id = ?
         AND used_at IS NULL AND expires_at > ?'
    );
    $consume->execute([$now, $digest, $userId, $now]);
    if ($consume->rowCount() !== 1) {
        $database->rollBack();
        fail($invalidLink, 400, 'token');
    }

    $update = $database->prepare('UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?');
    $update->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
    $revoke = $database->prepare('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL');
    $revoke->execute([$now, $userId]);
    $clear = $database->prepare('DELETE FROM login_attempts WHERE login_key = ?');
    $clear->execute([hash('sha256', strtolower($email))]);
    $database->commit();
} catch (RuntimeException $error) {
    if ($database !== null && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('PowerWatch reset password: ' . $error->getMessage());
    fail('Could not reset your password. Please try again.', 503);
}

ok(['reset' => true]);
