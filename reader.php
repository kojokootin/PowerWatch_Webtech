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
    <link rel="stylesheet" href="reader.css">
</head>
<body>
    <div class="app-shell">
        <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
        <main class="main">
            <?php include __DIR__ . '/includes/ewia-header.php'; ?>
            <p id="ewiaShellStatus" class="reader-message" role="status"></p>
            <div class="page-intro">
                <div>
                    <h2>Meter connection</h2>
                    <p>Pair a reader and simulate readings for your electricity meter.</p>
                </div>
            </div>
            <p id="reader-message" class="reader-message" role="status">Loading reader…</p>

            <p id="member-reader-notice" hidden>Your household manager can pair a reader.</p>
            <form class="card reader-panel" id="pairForm" hidden>
                <div class="card-heading"><div><h3>Pair a reader</h3></div></div>
                <div class="field">
                    <label for="device-code">Device code</label>
                    <input id="device-code" name="deviceCode" maxlength="12" placeholder="PW-4K7Q2M" required>
                </div>
                <button class="btn reader-submit" type="submit">Pair reader</button>
            </form>

            <section class="card reader-panel" id="readerCard" aria-labelledby="reader-code" hidden>
                <div class="card-heading">
                    <div><h3 id="reader-code"></h3></div>
                    <span id="reader-connection" class="demo-pill"></span>
                </div>
                <p id="reader-warning" class="reader-warning" hidden>The reader hasn’t reported for more than an hour.</p>
                <dl class="reader-metrics">
                    <div><dt>Last seen</dt><dd id="reader-last-seen"></dd></div>
                    <div><dt>Latest meter total</dt><dd id="reader-kwh"></dd></div>
                    <div><dt>Battery</dt><dd id="reader-battery"></dd></div>
                    <div><dt>Signal</dt><dd id="reader-signal"></dd></div>
                    <div><dt>Readings today</dt><dd id="reader-count"></dd></div>
                </dl>
                <form id="simulate-form" class="reader-simulate">
                    <div class="reader-actions">
                        <div class="field">
                            <label for="simulate-hours">Hours to simulate</label>
                            <input id="simulate-hours" name="hours" type="number" min="1" max="24" step="1" value="1" required>
                        </div>
                        <button class="btn" id="simulateBtn" type="submit">Simulate readings</button>
                        <button class="btn btn-secondary" id="unpairBtn" type="button">Unpair reader</button>
                    </div>
                    <p>Each simulated hour adds four readings to your meter records.</p>
                </form>
            </section>
            <noscript><p>Enable JavaScript to use the smart reader.</p></noscript>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/reader.js"></script>
</body>
</html>
