<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | PowerWatch</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="tracker.css">
</head>
<body>
    <?php require __DIR__ . '/includes/app-header.php'; ?>
    <main class="wrap" aria-labelledby="dashboard-title">
        <div class="overview">
            <div>
                <p id="asOf" class="period" hidden></p>
                <h1 id="dashboard-title">Energy overview</h1>
            </div>
            <a class="linkbtn" href="tracker.php">Record a reading</a>
        </div>

        <p id="toast" class="toast" role="status" hidden></p>
        <p id="loading" role="status">Loading your energy figures&hellip;</p>
        <p id="dashNotice" class="notice" hidden></p>
        <noscript><p>Enable JavaScript to load your energy figures.</p></noscript>

        <section id="figures" class="figures" aria-label="Energy figures" hidden>
            <article class="card">
                <h2>Used this month</h2>
                <p id="usageKwh" class="value"></p>
                <p id="usageCost" class="detail"></p>
            </article>
            <article class="card">
                <h2>Average per day</h2>
                <p id="avgKwh" class="value"></p>
                <p id="avgFoot" class="detail"></p>
            </article>
            <article class="card credit">
                <h2>Estimated credit</h2>
                <p id="credit" class="value"></p>
                <p id="daysLeft" class="detail"></p>
                <p id="basedOn" class="muted"></p>
            </article>
            <article class="card">
                <h2>Monthly budget</h2>
                <p id="budgetPct" class="value"></p>
                <progress id="budget-progress" aria-label="Budget used" max="100" hidden></progress>
                <p id="budgetOf" class="detail"></p>
                <p id="projected" class="muted"></p>
            </article>
        </section>

        <section id="tipCard" class="card tip" aria-labelledby="tipTitle" hidden>
            <p class="eyebrow">Saving tip</p>
            <h2 id="tipTitle"></h2>
            <p id="tipBody" class="muted"></p>
        </section>

        <section class="card explainer" aria-labelledby="explainer-title">
            <h2 id="explainer-title">How these are worked out</h2>
            <dl>
                <dt>Used this month</dt>
                <dd>Your latest meter reading minus your reading at the start of the month.</dd>
                <dt>Estimated credit</dt>
                <dd>Your starting credit, plus every top-up you recorded, minus the cost of what you used.</dd>
                <dt>Days left</dt>
                <dd>Your credit divided by what you spend a day, rounded down.</dd>
                <dt>Price per kWh</dt>
                <dd><span id="tariff"></span> &mdash; change it on the Record page.</dd>
            </dl>
            <p class="muted">Your meter reading is the truth. Credit and days left are estimates.</p>
        </section>
    </main>

    <script src="assets/js/api.js"></script>
    <script>
        const dashboardStatus = document.getElementById('loading');
        const dashboardNotice = document.getElementById('dashNotice');

        /** Set an element's text, hiding it when there is nothing to say. */
        function showValue(id, value) {
            const element = document.getElementById(id);
            element.textContent = value;
            element.hidden = value === '';
        }

        /** Long date for the "Figures as of" line, from a YYYY-MM-DD string. */
        function longDate(day) {
            // Midday avoids the date shifting a day either way across time zones.
            return new Date(day + 'T12:00:00').toLocaleDateString('en-GB', {
                day: 'numeric', month: 'long', year: 'numeric'
            });
        }

        function showDashboard(data) {
            showValue('asOf', data.lastUpdated ? 'Figures as of ' + longDate(data.lastUpdated) : '');

            // Card 1: used this month, with the cost underneath.
            showValue('usageKwh', kwh(data.totalConsumptionKwh));
            showValue('usageCost', cedi(data.monthCostGhs) + ' · ' + data.periodLabel);

            // Card 2: average per day. Null until there are two readings.
            showValue('avgKwh', data.dailyConsumptionKwh === null ? '–' : kwh(data.dailyConsumptionKwh));
            showValue('avgFoot', data.dailySpendingGhs === null
                ? 'Not enough readings yet' : cedi(data.dailySpendingGhs) + ' a day');

            // Card 3: estimated credit and days left.
            showValue('credit', cedi(data.estimatedCreditGhs));
            const days = data.estimatedDaysRemaining;
            showValue('daysLeft', days === null
                ? 'Add another reading to estimate days left'
                : '≈ ' + days + (days === 1 ? ' day left' : ' days left'));
            showValue('basedOn', days === null ? '' : 'Based on ' + data.daysBasedOn);

            // Card 4: budget used, with the projection underneath.
            const percent = data.budgetUsedPct;
            showValue('budgetPct', percent === null ? 'No budget set' : percent + '%');
            showValue('budgetOf', percent === null
                ? '' : cedi(data.monthCostGhs) + ' of ' + cedi(data.monthlyBudgetGhs) + ' used');
            showValue('projected', data.projectedMonthCostGhs === null
                ? '' : 'Projected for the month: ' + cedi(data.projectedMonthCostGhs));

            if (percent !== null) {
                const progress = document.getElementById('budget-progress');
                progress.value = Math.min(100, Math.max(0, percent));
                progress.hidden = false;
            }

            showValue('tariff', cedi(data.tariffGhsPerKwh));

            // The tip card is hidden when the API sends no tip.
            if (data.tip) {
                showValue('tipTitle', data.tip.title);
                showValue('tipBody', data.tip.body);
                document.getElementById('tipCard').hidden = false;
            }

            dashboardNotice.textContent = 'Credit and days left are estimates from the readings and '
                + 'top-ups you recorded. Check your meter to confirm.';
            dashboardNotice.hidden = false;

            document.getElementById('figures').hidden = false;
        }

        async function loadDashboard() {
            // api() sends the visitor to login.php itself if the session has ended.
            const result = await api('dashboard/summary.php');

            if (result.ok !== true) {
                dashboardNotice.textContent = result.error;
                dashboardNotice.classList.add('notice-error');
                dashboardNotice.hidden = false;
            } else {
                showDashboard(result.data);
            }

            dashboardStatus.hidden = true;
        }

        loadDashboard();
    </script>
</body>
</html>
