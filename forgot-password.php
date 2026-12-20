<?php

require_once __DIR__ . '/api/config/app.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$isReset = false;
require __DIR__ . '/includes/recovery-form.php';
