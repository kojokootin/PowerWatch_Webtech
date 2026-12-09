<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | PowerWatch</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <span class="wordmark">PowerWatch</span>
            <span class="account"><?= $username ?></span>
        </div>
    </header>
    <main class="wrap" aria-labelledby="dashboard-title">
        <div class="overview">
            <div>
                <p id="period" class="period" hidden></p>
                <h1 id="dashboard-title">Energy overview</h1>
            </div>
            <p id="last-reading" class="muted" hidden></p>
        </div>
        <p id="loading" role="status">Loading your energy figures…</p>
        <p id="dashboard-error" role="alert" hidden></p>
        <noscript><p>Enable JavaScript to load your energy figures.</p></noscript>
        <section id="figures" class="figures" aria-label="Energy figures" hidden>
            <article class="card">
                <h2>Used this month</h2>
                <p id="month-usage" class="value"></p>
                <p id="month-cost" class="detail"></p>
            </article>
            <article class="card">
                <h2>Average per day</h2>
                <p id="daily-usage" class="value"></p>
            </article>
            <article class="card credit">
                <h2>Estimated credit</h2>
                <p id="credit" class="value"></p>
                <p id="days-left" class="detail"></p>
                <p id="estimate-basis" class="muted"></p>
            </article>
            <article class="card">
                <h2>Monthly budget</h2>
                <p id="budget-used" class="value"></p>
                <progress id="budget-progress" aria-label="Budget used" max="100" hidden></progress>
                <p id="budget-target" class="detail"></p>
                <p id="budget-projection" class="muted"></p>
            </article>
        </section>
    </main>
    <script>
        const dashboardStatus = document.getElementById('loading');
        const dashboardError = document.getElementById('dashboard-error');
        const numberFormat = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 2 });
        const moneyFormat = new Intl.NumberFormat('en-GH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        const money = (value) => `GH₵${moneyFormat.format(value)}`;
        const energy = (value) => `${numberFormat.format(value)} kWh`;

        function showValue(id, value) {
            const element = document.getElementById(id);
            element.textContent = value;
            element.hidden = value === '';
        }

        function showDashboard(data) {
            showValue('period', data.periodLabel);
            showValue('last-reading', data.lastUpdated ? `Latest reading: ${data.lastUpdated}` : '');
            showValue('month-usage', energy(data.totalConsumptionKwh));
            showValue('month-cost', `${money(data.monthCostGhs)} estimated cost`);
            showValue('daily-usage', data.dailyConsumptionKwh === null
                ? 'Not enough readings yet' : energy(data.dailyConsumptionKwh));
            showValue('credit', money(data.estimatedCreditGhs));
            const days = data.estimatedDaysRemaining;
            showValue('days-left', days === null ? 'Days remaining unavailable'
                : `${days} ${days === 1 ? 'day' : 'days'} left`);
            showValue('estimate-basis', days === null ? '' : `Based on ${data.daysBasedOn}`);

            const percent = data.budgetUsedPct;
            showValue('budget-used', percent === null ? 'No budget set' : `${numberFormat.format(percent)}%`);
            showValue('budget-target', percent === null ? '' : `of ${money(data.monthlyBudgetGhs)} used`);
            showValue('budget-projection', data.projectedMonthCostGhs === null ? ''
                : `Projected month cost: ${money(data.projectedMonthCostGhs)}`);
            if (percent !== null) {
                const progress = document.getElementById('budget-progress');
                progress.value = Math.min(100, Math.max(0, percent));
                progress.hidden = false;
            }

            document.getElementById('figures').hidden = false;
        }

        async function loadDashboard() {
            try {
                const response = await fetch('api/dashboard/summary.php', { credentials: 'same-origin' });
                if (response.status === 401) {
                    window.location.replace('login.php');
                    return;
                }

                const result = await response.json();
                if (!response.ok || result.ok !== true) {
                    dashboardError.textContent = result.error || 'Could not load your energy figures.';
                    dashboardError.hidden = false;
                    return;
                }

                showDashboard(result.data);
            } catch {
                dashboardError.textContent = 'Could not load your energy figures. Refresh to try again.';
                dashboardError.hidden = false;
            } finally {
                dashboardStatus.hidden = true;
            }
        }

        loadDashboard();
