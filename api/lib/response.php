<?php

/**
 * XAMPP's shared php.ini sets serialize_precision=100, which makes json_encode
 * print 69.6 as 69.599999999999994315658113919198513031005859375. Shortest
 * round-trip output (-1) keeps the JSON contract readable for the front end.
 */
ini_set('serialize_precision', '-1');

function ok($data = null) {
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code(200);

    echo json_encode([
        'ok' => true,
        'data' => $data
    ]);

    exit;
}

function fail($message, $status = 400, $field = null) {
    http_response_code($status);
    header('Content-Type: application/json');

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
    $contentType = explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0];
    if (strtolower(trim($contentType)) !== 'application/json') {
        fail('Send a JSON request.', 415);
    }

    $text = file_get_contents('php://input');
    $data = json_decode($text, true);

    return is_array($data) ? $data : [];
}