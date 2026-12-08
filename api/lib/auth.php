<?php

require_once __DIR__ . '/response.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        fail('Please sign in.', 401);
    }

    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username']
    ];
}

function signIn($userId, $username) {
    session_regenerate_id(true);

    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
}