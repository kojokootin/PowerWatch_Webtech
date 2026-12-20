<?php

require_once __DIR__ . '/household.php';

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

    $database = null;
    try {
        $database = db();
        $membership = householdMembership($database, (int) $_SESSION['user_id']);
    } catch (RuntimeException $error) {
        householdRequestError($database, $error);
    }

    $_SESSION['household_id'] = $membership['household_id'];
    $_SESSION['household_role'] = $membership['role'];
    return [
        'user_id' => (int) $_SESSION['user_id'],
        'username' => $_SESSION['username']
    ] + $membership;
}

function requireManager(): array
{
    $account = requireLogin();
    try {
        assertHouseholdManager($account);
    } catch (HouseholdError $error) {
        fail($error->getMessage(), 403);
    }
    return $account;
}

function signIn($userId, $username) {
    $membership = householdMembership(db(), (int) $userId);
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Could not start your sign-in session.');
    }

    $_SESSION = [];

    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['household_id'] = $membership['household_id'];
    $_SESSION['household_role'] = $membership['role'];
}