<?php
/**
 * Task 12.2 - change the account password.
 *
 * The current password is required, so someone who finds an unlocked machine
 * cannot lock the owner out of their own account.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$me = requireLogin();
$in = body();

$currentPassword = $in['currentPassword'] ?? null;
$newPassword     = $in['newPassword'] ?? null;
$confirmPassword = $in['confirmPassword'] ?? null;

if (!is_string($currentPassword) || $currentPassword === '') {
    fail('Enter your current password.', 400, 'currentPassword');
}

if (!is_string($newPassword) || strlen($newPassword) < 8) {
    fail('Password must be at least 8 characters.', 400, 'newPassword');
}

if (!is_string($confirmPassword) || $newPassword !== $confirmPassword) {
    fail("Passwords don't match.", 400, 'confirmPassword');
}

if ($newPassword === $currentPassword) {
    fail('Your new password must be different from the current one.', 400, 'newPassword');
}

try {
    $pdo = db();

    $query = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $query->execute([$me['user_id']]);
    $user = $query->fetch();

    if ($user === false) {
        fail('Account not found.', 404);
    }

    if (!password_verify($currentPassword, $user['password_hash'])) {
        fail('That is not your current password.', 400, 'currentPassword');
    }

    $query = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $query->execute([password_hash($newPassword, PASSWORD_DEFAULT), $me['user_id']]);
} catch (PDOException $error) {
    error_log('PowerWatch change password: ' . $error->getMessage());
    fail('Could not change your password.', 500);
}

// A fresh session id after a credential change, so an old stolen cookie dies.
session_regenerate_id(true);

ok(['message' => 'Password changed.']);
