<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Settings';
$activePage = 'settings';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="recovery.css">
    <link rel="stylesheet" href="assets/css/ewia-bridge.css">
    <link rel="stylesheet" href="account.css">
</head>
<body>
    <div class="app-shell">
        <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
        <main class="main">
            <?php include __DIR__ . '/includes/ewia-header.php'; ?>
            <p id="ewiaShellStatus" class="recovery-status" role="status"></p>
            <div class="account-layout">
                <form class="card tracker-form" id="budget-form" aria-labelledby="budget-form-title">
                    <h2 id="budget-form-title">Budget and tariff</h2>
                    <label for="monthly-budget">Monthly budget (GH₵)</label>
                    <input id="monthly-budget" name="monthlyBudgetGhs" type="number" min="10" max="5000" step="0.01" required>
                    <label for="tariff">Tariff (GH₵ per kWh)</label>
                    <input id="tariff" name="tariffGhsPerKwh" type="number" min="0.10" max="10" step="0.0001" required>
                    <div class="form-actions">
                        <button id="save-budget" type="submit" disabled>Save budget and tariff</button>
                    </div>
                    <p id="budget-status" class="form-status" role="status">Loading…</p>
                </form>

                <form class="card tracker-form" id="alerts-form" aria-labelledby="alerts-form-title">
                    <h2 id="alerts-form-title">Alerts and reminders</h2>

                    <label for="usual-topup">Usual top-up (GH₵)</label>
                    <input id="usual-topup" name="usualTopUpGhs" type="number" min="1" max="5000" step="0.01" required>

                    <label for="usual-days">Days it usually lasts</label>
                    <input id="usual-days" name="usualTopUpDays" type="number" min="1" max="90" step="1" required>

                    <label for="low-credit">Warn me when credit is down to this many days</label>
                    <input id="low-credit" name="lowCreditDays" type="number" min="1" max="14" step="1" required>

                    <label for="budget-warn">Warn me at this much of the budget (%)</label>
                    <input id="budget-warn" name="budgetWarnPct" type="number" min="50" max="100" step="1" required>

                    <label for="reading-reminder">Remind me to read the meter after this many days</label>
                    <input id="reading-reminder" name="readingReminderDays" type="number" min="1" max="30" step="1" required>

                    <div class="form-actions">
                        <button id="save-alerts" type="submit" disabled>Save alert settings</button>
                    </div>
                    <p id="alerts-status" class="form-status" role="status">Loading…</p>
                </form>
            </div>
            <article class="card recovery-card">
                <div class="card-heading"><div><h3>Appearance</h3><p>Choose a comfortable viewing experience.</p></div></div>
                <button class="btn btn-ghost" id="themeToggleSettings" type="button">Switch theme</button>
            </article>
            <article class="card recovery-card">
                <div class="card-heading"><div><h3>Delete account</h3><p>This permanently deletes your account and its records.</p></div></div>
                <button class="btn btn-secondary" type="button" id="openDeleteAccount">Delete account</button>
            </article>
            <dialog class="card delete-account-dialog" id="deleteAccountDialog" aria-labelledby="deleteAccountTitle">
                <form id="deleteAccountForm">
                    <div class="card-heading">
                        <div>
                            <h3 id="deleteAccountTitle">Permanently delete your account?</h3>
                            <p>Enter your current password to confirm. This can’t be undone.</p>
                        </div>
                    </div>
                    <div class="field">
                        <label for="deletePassword">Current password</label>
                        <input id="deletePassword" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <p id="recoveryStatus" role="status" class="recovery-status"></p>
                    <div class="recovery-actions">
                        <button class="btn btn-secondary" id="cancelDeleteAccount" type="button">Cancel</button>
                        <button class="btn delete-confirmation" type="submit">Permanently delete account</button>
                    </div>
                </form>
            </dialog>
        </main>
    </div>
    <script type="module" src="assets/js/ewia-shell.js"></script>
    <script type="module" src="assets/js/recovery.js"></script>
    <script type="module" src="assets/js/settings.js"></script>
</body>
</html>
