<?php
/**
 * Task 11.4 - history page.
 *
 * Lists the readings and top-ups for one month, and lets the user correct or
 * remove an entry. Everything is loaded by assets/js/history.js from
 * api/history/entries.php, so this file is only the markup.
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
    <title>History | PowerWatch</title>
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
                <a href="profile.php">Profile</a>
                <a href="settings.php">Settings</a>
                <span><?= $username ?></span>
            </nav>
        </div>
    </header>

    <main class="wrap">
        <div class="overview">
            <div>
                <p class="period" id="history-month-label">History</p>
                <h1>Your entries</h1>
            </div>
            <form class="month-picker" id="history-filter">
                <label for="history-month">Month</label>
                <input id="history-month" name="month" type="month">
            </form>
        </div>

        <div class="figures history-totals">
            <div class="card">
                <h2>Used this month</h2>
                <p class="value" id="history-used">—</p>
                <p class="muted" id="history-cost"></p>
            </div>
            <div class="card">
                <h2>Topped up</h2>
                <p class="value" id="history-topped-up">—</p>
                <p class="muted">Across the same month</p>
            </div>
        </div>

        <section class="card history-table-card" aria-labelledby="history-entries-title">
            <h2 id="history-entries-title">Readings and top-ups</h2>
            <p id="history-status" class="form-status" role="status">Loading your history…</p>
            <div class="table-scroll">
                <table class="history-table" id="history-table" hidden>
                    <caption class="visually-hidden">Meter readings and top-ups for the chosen month</caption>
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Type</th>
                            <th scope="col">Value</th>
                            <th scope="col">Note</th>
                            <th scope="col">Source</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody id="history-rows"></tbody>
                </table>
            </div>
        </section>

        <form class="card tracker-form history-editor" id="history-editor" hidden aria-labelledby="history-editor-title">
            <h2 id="history-editor-title">Edit entry</h2>
            <label for="edit-date" id="edit-date-label">Date</label>
            <input id="edit-date" name="date" type="date" required>
            <label for="edit-value" id="edit-value-label">Value</label>
            <input id="edit-value" name="value" type="number" step="0.01" min="0" required>
            <label for="edit-note">Note (optional)</label>
            <input id="edit-note" name="note" maxlength="255">
            <div class="form-actions">
                <button id="save-entry" type="submit">Save changes</button>
                <button id="cancel-entry-edit" type="button" class="subtle">Cancel</button>
            </div>
            <p id="history-editor-status" class="form-status" role="status"></p>
        </form>

        <noscript><p>Enable JavaScript to view your history.</p></noscript>
    </main>
    <script type="module" src="assets/js/history.js"></script>
</body>
</html>
