<?php
/**
 * Shared helpers for the PowerWatch test scripts (tasks 7.4, 9.1 and 9.2).
 *
 * Every script that uses this talks to the real HTTP endpoints, so what it
 * checks is what the front end will get. reseed() re-imports schema.sql and
 * seed.sql, which restores the team's demo password hashes, so a test run
 * leaves the database exactly as it found it.
 */

ini_set('serialize_precision', '-1');

const BASE_URL      = 'http://localhost/PowerWatch_Webtech/api';
const TEST_PASSWORD = 'harness-only-pw';
const DEMO_EMAIL    = 'demo@powerwatch.test';
const OTHER_EMAIL   = 'test2@powerwatch.test';
const MYSQL_BIN     = '/Applications/XAMPP/xamppfiles/bin/mysql';

$GLOBALS['pw_cookie']  = sys_get_temp_dir() . '/powerwatch-test-cookies.txt';
$GLOBALS['pw_results'] = [];

function pdo(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO('mysql:host=localhost;dbname=powerwatch;charset=utf8mb4', 'root', '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    return $pdo;
}

/**
 * Re-import the schema and the sample data, then give both seed accounts a
 * password this script knows. The next reseed puts the real hashes back.
 */
function reseed(bool $withTestPasswords = true): void
{
    $root = dirname(__DIR__);

    foreach (['database/PowerWatch__final_database.sql', 'database/seed.sql'] as $file) {
        $command = sprintf('%s -uroot powerwatch < %s 2>&1', escapeshellarg(MYSQL_BIN), escapeshellarg("$root/$file"));
        exec($command, $output, $status);

        if ($status !== 0) {
            fwrite(STDERR, "Could not import $file:\n" . implode("\n", $output) . "\n");
            exit(1);
        }
    }

    if ($withTestPasswords) {
        $statement = pdo()->prepare('UPDATE users SET password_hash = ? WHERE email IN (?, ?)');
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
    $GLOBALS['pw_cookie'] = sys_get_temp_dir() . '/powerwatch-empty-cookies.txt';

    if (file_exists($GLOBALS['pw_cookie'])) {
        unlink($GLOBALS['pw_cookie']);
    }

    $response = call($path, $data);
    $GLOBALS['pw_cookie'] = $saved;

    return $response;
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
