<?php
/**
 * Task 12.1 - the account details shown on the profile page.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail('Use GET.', 405);
}

require_once __DIR__ . '/../lib/auth.php';

$userId = requireLogin()['user_id'];

try {
    $query = db()->prepare(
        'SELECT u.id, u.username, u.email, u.role, u.created_at,
                (SELECT COUNT(*) FROM readings r WHERE r.user_id = u.id) AS reading_count,
                (SELECT COUNT(*) FROM topups t WHERE t.user_id = u.id) AS topup_count
         FROM users u
         WHERE u.id = ?'
    );
    $query->execute([$userId]);
    $user = $query->fetch();
} catch (PDOException $error) {
    error_log('PowerWatch profile: ' . $error->getMessage());
    fail('Could not load your profile.', 500);
}

if ($user === false) {
    fail('Account not found.', 404);
}

ok([
    'userId'       => (int) $user['id'],
    'username'     => $user['username'],
    'email'        => $user['email'],
    'role'         => $user['role'],
    // The front end prints this as-is, so format it here rather than in JS.
    'memberSince'  => date('j M Y', strtotime($user['created_at'])),
    'readingCount' => (int) $user['reading_count'],
    'topUpCount'   => (int) $user['topup_count'],
]);
