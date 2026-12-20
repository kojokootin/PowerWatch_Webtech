<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Electricity tracker';
$activePage = 'tracker';
$today = (new DateTimeImmutable('today', new DateTimeZone('Africa/Accra')))->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Electricity tracker | PowerWatch</title>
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
                    <h2 id="tracker-title">Track your electricity</h2>
                    <p>Record meter readings and prepaid top-ups.</p>
                </div>
                <a class="btn btn-secondary" href="dashboard.php">View overview</a>
            </div>
            <div class="notice">Enter the cumulative kWh shown on your meter. A top-up records money paid.</div>
            <p id="tracker-status" role="status">Loading meter settings…</p>
            <dl id="tracker-figures" class="tracker-figures" hidden>
                <div><dt>Latest meter total</dt><dd id="tracker-last-reading"></dd></div>
                <div><dt>Estimated credit</dt><dd id="tracker-credit"></dd></div>
                <div><dt>Budget used</dt><dd id="tracker-budget"></dd></div>
            </dl>
            <noscript><p>Enable JavaScript to use the electricity tracker.</p></noscript>
            <section id="tracker" class="tracker" aria-labelledby="tracker-title" hidden>
                <div class="grid tracker-forms">
                    <form class="card tracker-form" data-endpoint="meter-reading" aria-labelledby="reading-title">
                        <h3 id="reading-title">Record a meter reading</h3>
                        <div class="field">
                            <label for="meterKwh">Cumulative meter total (kWh)</label>
                            <input id="meterKwh" name="meterKwh" type="number" min="0" max="999999" step="0.01" required>
                        </div>
                        <div class="field">
                            <label for="readingDate">Reading date</label>
                            <input id="readingDate" name="readingDate" type="date" max="<?= $today ?>" value="<?= $today ?>" required>
                        </div>
                        <div class="field">
                            <label for="readingNote">Note (optional)</label>
                            <input id="readingNote" name="note" maxlength="255">
                        </div>
                        <button class="btn" type="submit">Save reading</button>
                        <p role="status" class="form-status"></p>
                    </form>
                    <form class="card tracker-form" data-endpoint="top-up" aria-labelledby="topup-title">
                        <h3 id="topup-title">Record a top-up</h3>
                        <div class="field">
                            <label for="amountGhs">Amount (GH₵)</label>
                            <input id="amountGhs" name="amountGhs" type="number" min="0.01" max="2000" step="0.01" required>
                        </div>
                        <div class="field">
                            <label for="topupDate">Top-up date</label>
                            <input id="topupDate" name="topupDate" type="date" max="<?= $today ?>" value="<?= $today ?>" required>
                        </div>
                        <div class="field">
                            <label for="topupNote">Note (optional)</label>
                            <input id="topupNote" name="note" maxlength="255">
                        </div>
                        <button class="btn" type="submit">Save top-up</button>
                        <p role="status" class="form-status"></p>
                    </form>
                    <form class="card tracker-form" data-endpoint="budget" aria-labelledby="budget-title" data-manager-only hidden>
                        <h3 id="budget-title">Budget and tariff</h3>
                        <div class="field">
                            <label for="monthlyBudgetGhs">Monthly budget (GH₵)</label>
                            <input id="monthlyBudgetGhs" name="monthlyBudgetGhs" type="number" min="10" max="5000" step="0.01" required>
                        </div>
                        <div class="field">
                            <label for="tariffGhsPerKwh">Tariff (GH₵ per kWh)</label>
                            <input id="tariffGhsPerKwh" name="tariffGhsPerKwh" type="number" min="0.10" max="10" step="0.01" required>
                        </div>
                        <button class="btn" type="submit">Save budget and tariff</button>
                        <p role="status" class="form-status"></p>
                    </form>
                    <form class="card tracker-form" data-endpoint="meter-id" aria-labelledby="meter-id-title" data-manager-only hidden>
                        <h3 id="meter-id-title">Meter settings</h3>
                        <div class="field">
                            <label for="saved-meter-id">Meter ID</label>
                            <input id="saved-meter-id" name="meterId" maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9\-]{0,31}" aria-describedby="saved-meter-id-hint">
                        </div>
                        <p id="saved-meter-id-hint" class="muted">Use the ID printed on your meter. Leave blank to clear it.</p>
                        <button class="btn" type="submit">Save meter ID</button>
                        <p role="status" class="form-status"></p>
                    </form>
                </div>
            </section>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/tracker.js"></script>
</body>
</html>
