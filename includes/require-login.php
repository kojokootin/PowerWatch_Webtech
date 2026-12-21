<?php

require_once __DIR__ . '/../api/lib/auth.php';

$currentAccount = currentAccount();
if ($currentAccount === null) {
    header('Location: login.php');
    exit;
}

$currentUsername = $currentAccount['username'];
