<?php

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function loginResponse(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    loginResponse(405, ['ok' => false, 'error' => 'Use POST to sign in.']);
}


$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? null;
$password = $input['password'] ?? null;

if (!is_string($email) || !is_string($password)) {
    loginResponse(400, ['ok' => false, 'error' => 'Enter your email and password.']);
}

$email = trim($email);
if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    loginResponse(400, ['ok' => false, 'error' => 'Enter a valid email address and password.']);
}

try {
    $database = new PDO(
        getenv('POWERWATCH_DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=powerwatch;charset=utf8mb4',
        getenv('POWERWATCH_DB_USER') ?: 'root',
        getenv('POWERWATCH_DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $query = $database->prepare('SELECT id, username, password_hash FROM users WHERE email = :email');
    $query->execute(['email' => $email]);
    $user = $query->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $error) {
    error_log('PowerWatch login: ' . $error->getMessage());
    loginResponse(500, ['ok' => false, 'error' => 'The PowerWatch database is unavailable.']);
}

if (!$user || !password_verify($password, $user['password_hash'])) {
    loginResponse(401, ['ok' => false, 'error' => 'Email or password is incorrect.']);
}

$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (!session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_secure' => $secureCookie,
    'cookie_samesite' => 'Lax',
]) || !session_regenerate_id(true)) {
    loginResponse(500, ['ok' => false, 'error' => 'Could not start your sign-in session.']);
}

$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = $user['username'];

loginResponse(200, ['ok' => true, 'data' => [
    'userId'   => (int) $user['id'],
    'username' => $user['username'],
]]);
