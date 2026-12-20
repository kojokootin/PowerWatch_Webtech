<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../api/config/db.php';

function result(string $label, bool $passed): void
{
    echo ($passed ? 'PASS' : 'FAIL') . " $label\n";
    if (!$passed) {
        $GLOBALS['releaseFailed'] = true;
    }
}

$GLOBALS['releaseFailed'] = false;
$settings = appConfig();
result('PHP 8.0 or newer', PHP_VERSION_ID >= 80000);
if (in_array('--production', $argv, true)) {
    result('Production mode enabled', $settings['environment'] === 'production');
}
foreach (['pdo_mysql', 'mbstring', 'session'] as $extension) {
    result("PHP extension $extension", extension_loaded($extension));
}

try {
    $database = db();
    result('Database connection', (int) $database->query('SELECT 1')->fetchColumn() === 1);
    $probes = [
        'Users and reset session version' => 'SELECT auth_version FROM users LIMIT 0',
        'Household settings and meter ID' => 'SELECT household_id, meter_id FROM settings LIMIT 0',
        'Household readings and reader timestamps' => 'SELECT household_id, reading_at, source FROM readings LIMIT 0',
        'Household top-ups' => 'SELECT household_id FROM topups LIMIT 0',
        'Appliances and categories' => 'SELECT household_id, category FROM appliances LIMIT 0',
        'Reader devices' => 'SELECT household_id, `signal` FROM devices LIMIT 0',
        'Household memberships and invites' =>
            'SELECT m.household_id FROM household_members m LEFT JOIN household_invites i ON i.household_id = m.household_id LIMIT 0',
        'Password reset tokens' => 'SELECT token_hash FROM password_resets LIMIT 0',
        'Sign-in rate limit' => 'SELECT blocked_until FROM login_attempts LIMIT 0',
        'Simulated meter history' => 'SELECT watt_minutes, appliance_readings FROM simulated_meter_samples LIMIT 0',
        'Appliance reader assignments' => 'SELECT appliance_id FROM appliance_readers LIMIT 0'
    ];
    foreach ($probes as $label => $sql) {
        try {
            $database->query($sql);
            result($label, true);
        } catch (PDOException $error) {
            result($label, false);
        }
    }
} catch (RuntimeException $error) {
    result('Database connection or configuration', false);
}

if ($settings['environment'] === 'production') {
    $url = parse_url($settings['app_url'] ?? '');
    result('HTTPS base URL configured', is_array($url) && ($url['scheme'] ?? '') === 'https' && isset($url['host']));
    result('Mail sender configured', (bool) filter_var($settings['reset_mail_from'] ?? '', FILTER_VALIDATE_EMAIL));
    result('Local mail outbox disabled', empty($settings['reset_outbox']));
    result('Live demo CSV readable', is_string($settings['demo_samples_file']) && is_readable($settings['demo_samples_file']));
}

exit($GLOBALS['releaseFailed'] ? 1 : 0);
