<?php

require_once __DIR__ . '/../api/lib/auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUsername = $_SESSION['username'];