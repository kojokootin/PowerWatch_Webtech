<?php
/**
 * Task 12.2 - change the account password.
 *
 * The current password is required, so someone who finds an unlocked machine
 * cannot lock the owner out of their own account.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/recovery.php';
require_once __DIR__ . '/../lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$me = requireLogin();
$in = body();

$currentPassword = $in['currentPassword'] ?? null;

if (!is_string($currentPassword) || $currentPassword === '') {
    fail('Enter your current password.', 400, 'currentPassword');
}

$newPassword = resetPasswordInput($in);

if ($newPassword === $currentPassword) {
    fail('Your new password must be different from the current one.', 400, 'newPassword');
}

try {
    $pdo = db();
    $pdo->beginTransaction();

    $query = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? FOR UPDATE');
    $query->execute([$me['user_id']]);
    $user = $query->fetch();

    if ($user === false) {
        fail('Account not found.', 404);
    }

    if (!password_verify($currentPassword, $user['password_hash'])) {
        fail('That is not your current password.', 400, 'currentPassword');
    }

    $query = $pdo->prepare('UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?');
    $query->execute([password_hash($newPassword, PASSWORD_DEFAULT), $me['user_id']]);
    $invalidate = $pdo->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL');
    $invalidate->execute([$me['user_id']]);
    $pdo->commit();
} catch (PDOException $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('PowerWatch change password: ' . $error->getMessage());
    fail('Could not change your password.', 500);
}

signIn($me['user_id'], $me['username']);

ok(['message' => 'Password changed.']);
