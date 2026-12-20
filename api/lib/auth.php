<?php

require_once __DIR__ . '/household.php';

if (!session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_secure' => powerwatchHttps(),
    'cookie_samesite' => 'Lax',
])) {
    throw new RuntimeException('Could not start your sign-in session.');
}

function accountAuthVersion(PDO $database, int $userId): ?int
{
    $lookup = $database->prepare('SELECT auth_version FROM users WHERE id = ?');
    $lookup->execute([$userId]);
    $version = $lookup->fetchColumn();
    return $version === false ? null : (int) $version;
}

function currentAccount(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    $database = null;
    try {
        $database = db();
        $userId = (int) $_SESSION['user_id'];
        $version = accountAuthVersion($database, $userId);
        if ($version === null || $version !== (int) ($_SESSION['auth_version'] ?? 0)) {
            endSession();
            return null;
        }
        $membership = householdMembership($database, $userId);
    } catch (RuntimeException $error) {
        householdRequestError($database, $error);
    }

    $_SESSION['household_id'] = $membership['household_id'];
    $_SESSION['household_role'] = $membership['role'];
    return ['user_id' => $userId, 'username' => $_SESSION['username']] + $membership;
}

function requireLogin(): array
{
    $account = currentAccount();
    if ($account === null) {
        fail('Please sign in.', 401);
    }
    return $account;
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

function signIn(int $userId, string $username, ?int $expectedAuthVersion = null): void
{
    $database = db();
    $version = accountAuthVersion($database, $userId);
    if ($version === null || ($expectedAuthVersion !== null && $version !== $expectedAuthVersion)) {
        throw new DomainException('Email or password is incorrect.');
    }
    $membership = householdMembership($database, $userId);
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Could not start your sign-in session.');
    }

    $_SESSION = [];

    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['auth_version'] = $version;
    $_SESSION['household_id'] = $membership['household_id'];
    $_SESSION['household_role'] = $membership['role'];
}

function endSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite']
        ]);
    }
    session_destroy();
}
