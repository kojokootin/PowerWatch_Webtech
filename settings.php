<?php
/**
 * Task 12.5 - settings page.
 *
 * Two separate forms on purpose. Budget and tariff belong to
 * api/tracker/budget.php, which has owned those two columns since task 6;
 * everything else belongs to api/settings/save.php. One page, two endpoints,
 * so neither endpoint writes the other's columns.
 */

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings | PowerWatch</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="account.css">
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <span class="wordmark">PowerWatch</span>
            <nav aria-label="Account navigation" class="account">
                <a href="dashboard.php">Dashboard</a>
                <a href="appliances.php">Appliances</a>
                <a href="reader.php">Smart reader</a>
                <a href="household.php">Household</a>
                <a href="history.php">History</a>
                <a href="profile.php">Profile</a>
                <span><?= $username ?></span>
            </nav>
        </div>
    </header>

    <main class="wrap">
        <div class="overview"><h1>Settings</h1></div>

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

        <noscript><p>Enable JavaScript to change your settings.</p></noscript>
    </main>
    <script type="module" src="assets/js/settings.js"></script>
</body>
</html>
