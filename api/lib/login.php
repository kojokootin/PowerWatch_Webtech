<?php

require_once __DIR__ . '/../config/db.php';

const LOGIN_RETRY_WINDOW = 600;
const LOGIN_FAILURE_LIMIT = 5;
const LOGIN_DUMMY_HASH = '$2y$10$UY7SnZyi/uxkZjVftf7mO.DzUVHs1woL/TKr6qBAK5Ehr2vaoLiVq';

class LoginThrottleException extends RuntimeException
{
    public int $retryAfter;

    public function __construct(int $retryAfter)
    {
        parent::__construct('Too many sign-in attempts. Please wait and try again.');
        $this->retryAfter = $retryAfter;
    }
}

function authenticate($email, $password): void
{
    if (!is_string($email) || !is_string($password)) {
        throw new InvalidArgumentException('Enter your email and password.');
    }

    $email = strtolower(trim($email));
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        throw new InvalidArgumentException('Enter a valid email address and password.');
    }

    $database = db();
    $key = hash('sha256', $email);
    $failure = null;

    try {
        $database->beginTransaction();
        $create = $database->prepare(
            'INSERT INTO login_attempts (login_key) VALUES (?)
             ON DUPLICATE KEY UPDATE login_key = login_attempts.login_key'
        );
        $create->execute([$key]);

        $lookup = $database->prepare(
            'SELECT failures, window_started, blocked_until FROM login_attempts WHERE login_key = ? FOR UPDATE'
        );
        $lookup->execute([$key]);
        $attempt = $lookup->fetch();
        $now = time();
        if ((int) $attempt['blocked_until'] > $now) {
            throw new LoginThrottleException((int) $attempt['blocked_until'] - $now);
        }

        $query = $database->prepare('SELECT id, username, password_hash, auth_version FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();

        $matches = strlen($password) <= 72 && !str_contains($password, chr(0)) &&
            password_verify($password, $user['password_hash'] ?? LOGIN_DUMMY_HASH);
        if ($user !== false && $matches) {
            $clear = $database->prepare('DELETE FROM login_attempts WHERE login_key = ?');
            $clear->execute([$key]);
        } else {
            $sameWindow = (int) $attempt['window_started'] > $now - LOGIN_RETRY_WINDOW;
            $failures = $sameWindow ? (int) $attempt['failures'] + 1 : 1;
            $blockedUntil = $failures >= LOGIN_FAILURE_LIMIT ? $now + LOGIN_RETRY_WINDOW : 0;
            $save = $database->prepare(
                'UPDATE login_attempts SET failures = ?, window_started = ?, blocked_until = ? WHERE login_key = ?'
            );
            $save->execute([$failures, $sameWindow ? $attempt['window_started'] : $now, $blockedUntil, $key]);
            $failure = $blockedUntil > 0 ? new LoginThrottleException(LOGIN_RETRY_WINDOW)
                : new DomainException('Email or password is incorrect.');
        }

        $database->commit();
    } catch (Throwable $error) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        throw $error;
    }

    if ($failure !== null) {
        throw $failure;
    }

    require_once __DIR__ . '/auth.php';
    signIn((int) $user['id'], $user['username'], (int) $user['auth_version']);
}
