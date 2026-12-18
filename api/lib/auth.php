<?php

require_once __DIR__ . '/response.php';

if (!session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
])) {
    throw new RuntimeException('Could not start your sign-in session.');
}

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
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Could not start your sign-in session.');
    }

    $_SESSION = [];

    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
}