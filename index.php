<?php

require_once __DIR__ . '/api/lib/auth.php';

header('Cache-Control: no-store');
header('Location: ' . (isset($_SESSION['user_id']) ? 'dashboard.php' : 'login.php'));
