<?php

date_default_timezone_set('Africa/Accra');

function db() {
    static $pdo = null;

    if ($pdo === null) {
<<<<<<< HEAD
        $dsn = 'mysql:host=localhost;dbname=powerwatch;charset=utf8mb4';

        $pdo = new PDO($dsn, 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
=======
        $pdo = new PDO(
            'mysql:host=localhost;dbname=powerwatch;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
>>>>>>> 244828c (push)
    }

    return $pdo;
}