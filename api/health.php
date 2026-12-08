<?php

require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json');

try {
<<<<<<< HEAD
    db()->query('SELECT 1');

    echo json_encode([
        'ok' => true,
        'db' => 'connected'
    ]);
=======
    db();

    echo json_encode([
        "ok" => true,
        "db" => "connected"
    ]);

>>>>>>> 244828c (push)
} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
<<<<<<< HEAD
        'ok' => false,
        'error' => 'Database not reachable'
=======
        "ok" => false,
        "error" => "Database not reachable"
>>>>>>> 244828c (push)
    ]);
}