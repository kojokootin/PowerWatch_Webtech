<?php

require_once __DIR__ . '/../config/db.php';

function authenticate($email, $password): void
{
    if (!is_string($email) || !is_string($password)) {
        throw new InvalidArgumentException('Enter your email and password.');
    }

    $email = trim($email);
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        throw new InvalidArgumentException('Enter a valid email address and password.');
    }

    $query = db()->prepare('SELECT id, username, password_hash FROM users WHERE email = :email');
    $query->execute(['email' => $email]);
    $user = $query->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        throw new DomainException('Email or password is incorrect.');
    }

    require_once __DIR__ . '/auth.php';
    signIn((int) $user['id'], $user['username']);
}
