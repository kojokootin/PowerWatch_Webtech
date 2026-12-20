<?php

require_once __DIR__ . '/api/lib/auth.php';

header('Cache-Control: no-store');
header('Location: ' . (currentAccount() !== null ? 'dashboard.php' : 'login.php'));
