<?php

require_once __DIR__ . '/../lib/login.php';
require_once __DIR__ . '/../lib/response.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST to sign in.', 405);
}

$input = body();

try {
    authenticate($input['email'] ?? null, $input['password'] ?? null);
} catch (InvalidArgumentException $error) {
    fail($error->getMessage(), 400);
} catch (LoginThrottleException $error) {
    header('Retry-After: ' . $error->retryAfter);
    fail($error->getMessage(), 429);
} catch (DomainException $error) {
    fail($error->getMessage(), 401);
} catch (PDOException $error) {
    error_log('PowerWatch login: ' . $error->getMessage());
    fail('The PowerWatch database is unavailable.', 500);
} catch (RuntimeException $error) {
    fail('Could not start your sign-in session.', 500);
}

ok();
