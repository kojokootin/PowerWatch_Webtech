<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Smart reader';
$activePage = 'reader';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Smart reader | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <div class="app-shell">
        <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
        <main class="main">
            <?php include __DIR__ . '/includes/ewia-header.php'; ?>
            <p id="ewiaShellStatus" class="form-status" role="status"></p>
            <div class="page-intro">
                <div>
                    <h2>Appliance readers</h2>
                    <p>Add a simulated reader to an appliance to see its individual power and energy use.</p>
                </div>
                <a class="btn btn-secondary" href="appliances.php">Manage appliances</a>
            </div>
            <section class="card reader-controls" aria-labelledby="reader-list-title">
                <div class="demo-header"><h3 id="reader-list-title">Appliances and readers</h3></div>
                <p id="reader-list-message" class="form-status" role="status">Loading appliances…</p>
                <ul id="reader-list" class="reader-list"></ul>
            </section>
            <?php include __DIR__ . '/includes/appliance-reader-live.php'; ?>
            <noscript><p>Enable JavaScript to use the smart readers.</p></noscript>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/live-demo.js"></script>
    <script type="module" src="assets/js/appliance-readers.js"></script>
</body>
</html>
