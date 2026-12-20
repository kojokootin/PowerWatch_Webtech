<?php

require_once __DIR__ . '/app.php';

date_default_timezone_set('Africa/Accra');

function db() {
    static $pdo = null;

    if ($pdo === null) {
        $settings = appConfig();
        $dsn = $settings['db_dsn'];
        $user = $settings['db_user'];
        $password = $settings['db_password'];

        if ($settings['environment'] === 'production') {
            if (!$dsn || !$user || !$password || strtolower($user) === 'root') {
                throw new RuntimeException('Configure a dedicated database user and password for production.');
            }
        } else {
            $dsn = $dsn ?: 'mysql:host=localhost;dbname=powerwatch;charset=utf8mb4';
            $user = $user ?: 'root';
            $password ??= '';
        }

        $connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        $connection->exec("SET time_zone = '+00:00'");
        $pdo = $connection;
    }

    return $pdo;
}