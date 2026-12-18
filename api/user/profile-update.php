<?php
/**
 * Task 12.1 - change the username or email on the account.
 *
 * The username is also what the header greets the user with, so the session
 * copy is refreshed here too; otherwise the page would keep the old name until
 * the next sign-in.
 */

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

$username = trim((string) ($in['username'] ?? ''));

// Same rule and wording as register.php, so the two forms agree.
if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
    fail('Username must be 3 to 50 letters, numbers or underscores.', 400, 'username');
}

$email = email($in['email'] ?? null, 'email');

try {
    $pdo = db();

    // Anyone else holding either value blocks the change. Excluding this user
    // keeps "save without changing anything" working.
    $query = $pdo->prepare(
        'SELECT username, email FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1'
    );
    $query->execute([$username, $email, $me['user_id']]);
    $clash = $query->fetch();

    if ($clash !== false) {
        if (strcasecmp($clash['username'], $username) === 0) {
            fail('That username is taken. Try another.', 409, 'username');
        }

        fail('An account with this email already exists.', 409, 'email');
    }

    $query = $pdo->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?');
    $query->execute([$username, $email, $me['user_id']]);
} catch (PDOException $error) {
    error_log('PowerWatch profile update: ' . $error->getMessage());
    fail('Could not save your profile.', 500);
}

$_SESSION['username'] = $username;

ok([
    'username' => $username,
    'email'    => $email,
    'message'  => 'Profile saved.',
]);
