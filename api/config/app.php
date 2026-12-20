<?php

function appConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $keys = [
        'environment' => 'POWERWATCH_ENV',
        'db_dsn' => 'POWERWATCH_DB_DSN',
        'db_user' => 'POWERWATCH_DB_USER',
        'db_password' => 'POWERWATCH_DB_PASSWORD',
        'app_url' => 'POWERWATCH_APP_URL',
        'reset_mail_from' => 'POWERWATCH_RESET_MAIL_FROM',
        'reset_outbox' => 'POWERWATCH_RESET_OUTBOX',
        'demo_samples_file' => 'POWERWATCH_DEMO_SAMPLES_FILE'
    ];

    $settings = require __DIR__ . '/../../config.example.php';
    $file = getenv('POWERWATCH_CONFIG_FILE');
    if ($file !== false && $file !== '') {
        $path = realpath($file);
        $webRoot = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 2));
        if ($path === false || !is_file($path) || $webRoot === false ||
            str_starts_with($path, rtrim($webRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException('The PowerWatch config file must be outside the public document root.');
        }
        $private = require $path;
        if (!is_array($private)) {
            throw new RuntimeException('The PowerWatch config file must return an array.');
        }
        $settings = array_replace($settings, $private);
    }

    foreach ($keys as $key => $variable) {
        $value = getenv($variable);
        if ($value !== false) {
            $settings[$key] = $value;
        }
    }

    if (!in_array($settings['environment'], ['development', 'production'], true)) {
        throw new RuntimeException('Invalid PowerWatch environment.');
    }

    $config = $settings;
    return $config;
}

function powerwatchHttps(): bool
{
    return in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['on', '1', 'true'], true);
}

function enforcePowerwatchWebConfig(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    try {
        $production = appConfig()['environment'] === 'production';
    } catch (RuntimeException $error) {
        error_log($error->getMessage());
        http_response_code(503);
        exit('PowerWatch is unavailable. Check the server configuration.');
    }

    if ($production) {
        ini_set('display_errors', '0');
        if (!powerwatchHttps()) {
            http_response_code(403);
            exit('Open PowerWatch over HTTPS.');
        }
    }
}

enforcePowerwatchWebConfig();
