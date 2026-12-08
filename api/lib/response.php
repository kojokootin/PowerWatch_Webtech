<?php

<<<<<<< HEAD
header('Content-Type: application/json');

function ok($data) {
    http_response_code(200);
=======
function ok($data = []) {
    http_response_code(200);
    header('Content-Type: application/json');
>>>>>>> 244828c (push)

    echo json_encode([
        'ok' => true,
        'data' => $data
    ]);

    exit;
}

function fail($message, $status = 400, $field = null) {
    http_response_code($status);
<<<<<<< HEAD
=======
    header('Content-Type: application/json');
>>>>>>> 244828c (push)

    $response = [
        'ok' => false,
        'error' => $message
    ];

    if ($field !== null) {
        $response['field'] = $field;
    }

    echo json_encode($response);

    exit;
}

function body() {
    $text = file_get_contents('php://input');
    $data = json_decode($text, true);

    return is_array($data) ? $data : [];
}