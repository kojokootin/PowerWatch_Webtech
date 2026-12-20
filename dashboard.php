<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Overview';
$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Overview | PowerWatch</title>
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
                    <h2>Household energy</h2>
                    <p id="last-reading" hidden></p>
                </div>
                <span id="period" class="date-label" hidden></span>
            </div>
            <p id="loading" role="status">Loading your energy figures…</p>
            <p id="dashboard-error" class="form-status error" role="alert" hidden></p>
            <noscript><p>Enable JavaScript to load your energy figures.</p></noscript>
            <section id="figures" class="grid stats-grid" aria-label="Energy figures" hidden>
                <article class="card stat-card">
                    <h3 class="stat-top">Used this month</h3>
                    <p id="month-usage" class="stat-value"></p>
                    <p id="month-cost" class="stat-foot"></p>
                </article>
                <article class="card stat-card">
                    <h3 class="stat-top">Average per day</h3>
                    <p id="daily-usage" class="stat-value"></p>
                </article>
                <article class="card stat-card credit">
                    <h3 class="stat-top">Estimated credit</h3>
                    <p id="credit" class="stat-value"></p>
                    <p id="days-left" class="stat-foot"></p>
                    <p id="estimate-basis" class="muted"></p>
                </article>
                <article class="card stat-card">
                    <h3 class="stat-top">Monthly budget</h3>
                    <p id="budget-used" class="stat-value"></p>
                    <progress id="budget-progress" aria-label="Budget used" max="100" hidden></progress>
                    <p id="budget-target" class="stat-foot"></p>
                    <p id="budget-projection" class="muted"></p>
                </article>
            </section>
            <div class="grid content-grid dashboard-links">
                <section class="card live-demo" id="tracker" aria-labelledby="tracker-link-title">
                    <div class="demo-header">
                        <div>
                            <h3 id="tracker-link-title">Electricity tracker</h3>
                            <p class="muted">Record a meter reading or prepaid top-up.</p>
                        </div>
                        <a class="btn" href="tracker.php">Open tracker</a>
                    </div>
                </section>
                <section class="card live-demo" aria-labelledby="reader-dashboard-title">
                    <div class="demo-header">
                        <div>
                            <h3 id="reader-dashboard-title">Smart reader</h3>
                            <p class="muted" id="readerStatus" role="status">Loading reader status…</p>
                        </div>
                        <a class="btn btn-secondary" href="reader.php">Manage reader</a>
                    </div>
                </section>
            </div>
            <section class="card live-demo" aria-labelledby="demo-title">
                <div class="demo-header">
                    <div>
                        <h3 id="demo-title">Live demo</h3>
                        <p class="muted">Playback of sample readings for a household meter and its appliances.</p>
                    </div>
                    <button class="btn" type="button" id="demo-toggle">Start simulation</button>
                </div>
                <p id="demo-status" class="muted" role="status"></p>
                <div id="demo-readings" class="demo-readings" hidden>
                    <dl class="demo-values">
                        <div><dt>Household power now</dt><dd id="demo-watts"></dd></div>
                        <div><dt>Simulated meter total</dt><dd id="demo-meter"></dd></div>
                        <div><dt>Simulation usage</dt><dd id="demo-used"></dd></div>
                    </dl>
                    <div>
                        <h3>Appliance power</h3>
                        <dl id="demo-appliances" class="demo-appliances"></dl>
                        <p id="demo-time" class="muted"></p>
                    </div>
                </div>
            </section>
            <section class="card dashboard-appliances" aria-labelledby="appliances-title">
                <div class="demo-header">
                    <h3 id="appliances-title">Appliance insights</h3>
                    <a class="btn btn-secondary" href="appliances.php">Manage appliances</a>
                </div>
                <div class="grid tracker-forms">
                    <div>
                        <p class="detail">Estimated daily usage</p>
                        <p id="appliance-list-status" class="form-status muted" role="status">Loading appliances…</p>
                        <ul id="appliance-list" class="appliance-list"></ul>
                    </div>
                    <details class="quick-appliance">
                        <summary>Add an appliance</summary>
                        <form class="tracker-form" id="appliance-form" aria-label="Add an appliance">
                            <div class="field">
                                <label for="appliance-name">Appliance name</label>
                                <input id="appliance-name" name="name" maxlength="100" required>
                            </div>
                            <div class="field">
                                <label for="appliance-wattage">Power rating (W)</label>
                                <input id="appliance-wattage" name="wattage" type="number" min="0.01" max="999999.99" step="0.01" required>
                            </div>
                            <div class="field">
                                <label for="appliance-hours">Hours used per day</label>
                                <input id="appliance-hours" name="hoursPerDay" type="number" min="0" max="24" step="0.01" required>
                            </div>
                            <div class="field">
                                <label for="appliance-quantity">Quantity</label>
                                <input id="appliance-quantity" name="quantity" type="number" min="1" max="65535" value="1" step="1" required>
                            </div>
                            <button class="btn" type="submit" disabled>Add appliance</button>
                            <p role="status" class="form-status" id="appliance-form-status"></p>
                        </form>
                    </details>
                </div>
            </section>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/dashboard.js"></script>
    <script type="module" src="assets/js/reader-status.js"></script>
    <script type="module" src="assets/js/live-demo.js"></script>
    <script type="module" src="assets/js/appliances.js"></script>
</body>
</html>
