<?php

// Copy outside the public document root and set POWERWATCH_CONFIG_FILE to its path.
return [
    'environment' => 'development',
    'db_dsn' => null,       // mysql:host=localhost;dbname=powerwatch;charset=utf8mb4
    'db_user' => null,
    'db_password' => null,
    'app_url' => null,      // Full HTTPS URL, including the app's folder if applicable
    'reset_mail_from' => null,
    'reset_outbox' => null, // Localhost only, outside the public document root
    'demo_samples_file' => null
];
