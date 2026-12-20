<?php
/**
 * Shared helpers for the PowerWatch test scripts (tasks 7.4, 9.1 and 9.2).
 *
 * Every script that uses this talks to the real HTTP endpoints, so what it
 * checks is what the front end will get. Reseeding drops and recreates the
 * tables in the disposable powerwatch_test database.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../api/config/db.php';

ini_set('serialize_precision', '-1');

define('BASE_URL', rtrim(getenv('POWERWATCH_TEST_API_URL') ?: '', '/'));
const TEST_PASSWORD = 'harness-only-pw';
const DEMO_EMAIL = 'demo@powerwatch.test';
const OTHER_EMAIL = 'test2@powerwatch.test';

if (BASE_URL === '' || !getenv('POWERWATCH_DB_DSN') || getenv('POWERWATCH_TEST_RESET') !== '1') {
    fwrite(STDERR, "Set POWERWATCH_TEST_API_URL, POWERWATCH_DB_DSN and POWERWATCH_TEST_RESET=1 for a disposable test instance.\n");
    exit(1);
}

$GLOBALS['pw_cookie'] = tempnam(sys_get_temp_dir(), 'powerwatch-test-');
$GLOBALS['pw_results'] = [];
register_shutdown_function(static function (): void {
    if (is_file($GLOBALS['pw_cookie'])) {
        unlink($GLOBALS['pw_cookie']);
    }
});

function pdo(): PDO
{
    return db();
}

function reseed(bool $withTestPasswords = true): void
{
    $database = db();
    if ($database->query('SELECT DATABASE()')->fetchColumn() !== 'powerwatch_test') {
        fwrite(STDERR, "The harness resets tables in the disposable powerwatch_test database only.\n");
        exit(1);
    }

    $root = dirname(__DIR__);
    foreach ([
        'database/PowerWatch__final_database.sql', 'database/seed.sql',
        'database/appliances.sql', 'database/smart_reader.sql', 'database/households.sql',
        'database/password_resets.sql', 'database/login_attempts.sql',
        'database/account_preferences_alerts.sql', 'database/seed_appliances.sql',
        'database/simulated_meter.sql'
    ] as $file) {
        $database->exec(file_get_contents("$root/$file"));
    }

    if ($withTestPasswords) {
        $statement = $database->prepare('UPDATE users SET password_hash = ? WHERE email IN (?, ?)');
        $statement->execute([password_hash(TEST_PASSWORD, PASSWORD_DEFAULT), DEMO_EMAIL, OTHER_EMAIL]);
    }
}

/** Send a request. $data null means GET; an array means POST with a JSON body. */
function call(string $path, ?array $data = null, ?string $rawBody = null): array
{
    $handle = curl_init(BASE_URL . '/' . ltrim($path, '/'));

    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEFILE     => $GLOBALS['pw_cookie'],
        CURLOPT_COOKIEJAR      => $GLOBALS['pw_cookie'],
        CURLOPT_TIMEOUT        => 15,
    ]);

    if ($data !== null || $rawBody !== null) {
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $rawBody ?? json_encode($data));
        curl_setopt($handle, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }

    $raw    = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $error  = curl_error($handle);
    curl_close($handle);

    if ($raw === false) {
        fwrite(STDERR, "Could not reach $path: $error\nIs Apache running?\n");
        exit(1);
    }

    $body = json_decode($raw, true);

    return [
        'status' => $status,
        'body'   => is_array($body) ? $body : [],
        'raw'    => $raw,
        'field'  => is_array($body) ? ($body['field'] ?? null) : null,
        'error'  => is_array($body) ? ($body['error'] ?? null) : null,
    ];
}

/** Send a request with no cookie jar at all, for the signed-out checks. */
function callSignedOut(string $path, ?array $data = null): array
{
    $saved = $GLOBALS['pw_cookie'];
    $empty = tempnam(sys_get_temp_dir(), 'powerwatch-signed-out-');
    $GLOBALS['pw_cookie'] = $empty;

    try {
        return call($path, $data);
    } finally {
        unlink($empty);
        $GLOBALS['pw_cookie'] = $saved;
    }
}

function signOutLocally(): void
{
    if (file_exists($GLOBALS['pw_cookie'])) {
        unlink($GLOBALS['pw_cookie']);
    }
}

function signIn(string $email, string $password = TEST_PASSWORD): void
{
    signOutLocally();

    $response = call('auth/login.php', ['email' => $email, 'password' => $password]);

    if (($response['body']['ok'] ?? false) !== true) {
        fwrite(STDERR, "Sign-in failed for $email: {$response['raw']}\n");
        exit(1);
    }
}

function summary(): array
{
    $response = call('dashboard/summary.php');

    if (($response['body']['ok'] ?? false) !== true) {
        fwrite(STDERR, "summary.php failed: {$response['raw']}\n");
        exit(1);
    }

    return $response['body']['data'];
}

/** POST good input and stop the run if it is refused, so nothing passes by accident. */
function post(string $path, array $data): array
{
    $response = call($path, $data);

    if (($response['body']['ok'] ?? false) !== true) {
        fwrite(STDERR, "$path refused good input ({$response['status']}): {$response['raw']}\n");
        exit(1);
    }

    return $response['body']['data'];
}

/* ---------------------------------------------------------------- results */

function check(string $group, string $label, $expected, $actual): void
{
    $pass = is_float($expected) || is_int($expected)
        ? ($actual !== null && is_numeric($actual) && abs((float) $actual - (float) $expected) < 0.005)
        : $expected === $actual;

    $GLOBALS['pw_results'][] = compact('group', 'label', 'expected', 'actual', 'pass');
}

/** Record a plain true/false observation, where there is no value to compare. */
function checkThat(string $group, string $label, bool $pass, string $saw = ''): void
{
    $GLOBALS['pw_results'][] = [
        'group'    => $group,
        'label'    => $label,
        'expected' => 'yes',
        'actual'   => $pass ? 'yes' : ($saw !== '' ? $saw : 'no'),
        'pass'     => $pass,
    ];
}

function report(string $title, int $width = 118): int
{
    echo "\n", str_repeat('=', $width), "\n$title\n", str_repeat('=', $width), "\n";
    printf("%-6s %-44s %-28s %-28s %s\n", 'Case', 'Check', 'Expected', 'Got', '');
    echo str_repeat('-', $width), "\n";

    $failed = 0;

    foreach ($GLOBALS['pw_results'] as $row) {
        if (!$row['pass']) {
            $failed++;
        }

        $show = static function ($value): string {
            $text = is_string($value) ? $value : var_export($value, true);

            return mb_strlen($text) > 27 ? mb_substr($text, 0, 24) . '...' : $text;
        };

        printf(
            "%-6s %-44s %-28s %-28s %s\n",
            $row['group'],
            mb_strlen($row['label']) > 43 ? mb_substr($row['label'], 0, 40) . '...' : $row['label'],
            $show($row['expected']),
            $show($row['actual']),
            $row['pass'] ? 'PASS' : 'FAIL'
        );
    }

    echo str_repeat('-', $width), "\n";
    printf("%d of %d checks passed.\n", count($GLOBALS['pw_results']) - $failed, count($GLOBALS['pw_results']));

    return $failed;
}
