<?php

date_default_timezone_set('Africa/Accra');

function db() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = getenv('POWERWATCH_DB_DSN') ?: 'mysql:host=localhost;dbname=powerwatch;charset=utf8mb4';
        $user = getenv('POWERWATCH_DB_USER') ?: 'root';
        $password = getenv('POWERWATCH_DB_PASSWORD');

        $connection = new PDO($dsn, $user, $password === false ? '' : $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        $connection->exec("SET time_zone = '+00:00'");
        $pdo = $connection;
    }

    return $pdo;
}