<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$today = (new DateTimeImmutable('today', new DateTimeZone('Africa/Accra')))->format('Y-m-d');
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
            <div class="account">
                <a href="appliances.php">Appliances</a>
                <a href="reader.php">Smart reader</a>
                <a href="household.php">Household</a>
                <a href="history.php">History</a>
                <a href="profile.php">Profile</a>
                <a href="settings.php">Settings</a>
                <span><?= $username ?></span>
                <button class="logout" id="sign-out" type="button">Sign out</button>
            </div>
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
        <noscript>
            <p>Enable JavaScript to load your energy figures.</p>
        </noscript>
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
        <section class="card live-demo" aria-labelledby="reader-dashboard-title">
            <div class="demo-header">
                <div>
                    <h2 id="reader-dashboard-title">Smart reader</h2>
                    <p class="muted" id="readerStatus" role="status">Loading reader status…</p>
                </div>
                <a href="reader.php">Manage reader</a>
            </div>
        </section>
        <section class="card live-demo" aria-labelledby="demo-title">
            <div class="demo-header">
                <div>
                    <h2 id="demo-title">Live demo</h2>
                    <p class="muted">Playback of sample readings for a household meter and its appliances.</p>
                </div>
                <button type="button" id="demo-toggle">Start simulation</button>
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
        <section id="tracker" class="tracker" aria-labelledby="tracker-title" hidden>
            <h2 id="tracker-title">Update your tracker</h2>
            <div class="tracker-forms">
                <form class="card tracker-form" data-endpoint="meter-reading" aria-labelledby="reading-title">
                    <h3 id="reading-title">Record a meter reading</h3>
                    <label for="meterKwh">Cumulative meter total (kWh)</label>
                    <input id="meterKwh" name="meterKwh" type="number" min="0" max="999999" step="0.01" required>
                    <label for="readingDate">Reading date</label>
                    <input id="readingDate" name="readingDate" type="date" max="<?= $today ?>" value="<?= $today ?>" required>
                    <label for="readingNote">Note (optional)</label>
                    <input id="readingNote" name="note" maxlength="255">
                    <button type="submit">Save reading</button>
                    <p role="status" class="form-status"></p>
                </form>
                <form class="card tracker-form" data-endpoint="top-up" aria-labelledby="topup-title">
                    <h3 id="topup-title">Record a top-up</h3>
                    <label for="amountGhs">Amount (GH₵)</label>
                    <input id="amountGhs" name="amountGhs" type="number" min="0.01" max="2000" step="0.01" required>
                    <label for="topupDate">Top-up date</label>
                    <input id="topupDate" name="topupDate" type="date" max="<?= $today ?>" value="<?= $today ?>" required>
                    <label for="topupNote">Note (optional)</label>
                    <input id="topupNote" name="note" maxlength="255">
                    <button type="submit">Save top-up</button>
                    <p role="status" class="form-status"></p>
                </form>
                <form class="card tracker-form" data-endpoint="budget" aria-labelledby="budget-title" data-manager-only hidden>
                    <h3 id="budget-title">Budget and tariff</h3>
                    <label for="monthlyBudgetGhs">Monthly budget (GH₵)</label>
                    <input id="monthlyBudgetGhs" name="monthlyBudgetGhs" type="number" min="10" max="5000" step="0.01" required>
                    <label for="tariffGhsPerKwh">Tariff (GH₵ per kWh)</label>
                    <input id="tariffGhsPerKwh" name="tariffGhsPerKwh" type="number" min="0.10" max="10" step="0.01" required>
                    <button type="submit">Save budget and tariff</button>
                    <p role="status" class="form-status"></p>
                </form>
                <form class="card tracker-form" data-endpoint="meter-id" aria-labelledby="meter-id-title" data-manager-only hidden>
                    <h3 id="meter-id-title">Meter settings</h3>
                    <label for="saved-meter-id">Meter ID</label>
                    <input id="saved-meter-id" name="meterId" maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9\-]{0,31}" aria-describedby="saved-meter-id-hint">
                    <p id="saved-meter-id-hint" class="muted">Use the ID printed on your meter. Leave blank to clear it.</p>
                    <button type="submit">Save meter ID</button>
                    <p role="status" class="form-status"></p>
                </form>
            </div>
        </section>
        <section class="tracker" aria-labelledby="appliances-title">
            <h2 id="appliances-title">Your appliances</h2>
            <div class="tracker-forms">
                <form class="card tracker-form" id="appliance-form" aria-labelledby="appliance-form-title">
                    <h3 id="appliance-form-title">Add an appliance</h3>
                    <label for="appliance-name">Appliance name</label>
                    <input id="appliance-name" name="name" maxlength="100" required>
                    <label for="appliance-wattage">Power rating (W)</label>
                    <input id="appliance-wattage" name="wattage" type="number" min="1" max="10000" step="1" required>
                    <label for="appliance-hours">Hours used per day</label>
                    <input id="appliance-hours" name="hoursPerDay" type="number" min="0" max="24" step="0.01" required>
                    <label for="appliance-quantity">Quantity</label>
                    <input id="appliance-quantity" name="quantity" type="number" min="1" max="65535" value="1" step="1" required>
                    <button type="submit" disabled>Add appliance</button>
                    <p role="status" class="form-status" id="appliance-form-status"></p>
                </form>
                <div class="card">
                    <h3>Estimated daily usage</h3>
                    <p id="appliance-list-status" class="form-status muted" role="status">Loading appliances…</p>
                    <ul id="appliance-list" class="appliance-list"></ul>
                </div>
            </div>
        </section>
    </main>
    <script type="module" src="assets/js/reader-status.js"></script>
    <script type="module" src="assets/js/live-demo.js"></script>
    <script type="module" src="assets/js/appliances.js"></script>
    <script type="module">
        import { request } from './assets/js/api.js';

        const signOut = document.getElementById('sign-out');
        signOut.addEventListener('click', async () => {
            signOut.disabled = true;
            try {
                const { response, result } = await request('api/auth/logout.php', {});
                if (!response.ok || result.ok !== true) throw new Error();
                window.location.replace('login.php');
            } catch {
                dashboardError.textContent = 'Could not sign out. Please try again.';
                dashboardError.hidden = false;
                signOut.disabled = false;
            }
        });

        const dashboardStatus = document.getElementById('loading');
        const dashboardError = document.getElementById('dashboard-error');
        const numberFormat = new Intl.NumberFormat('en-GH', {
            maximumFractionDigits: 2
        });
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
            showValue('last-reading', data.lastUpdated ?
                `Latest reading: ${energy(data.lastReadingKwh)} on ${data.lastUpdated}` : '');
            showValue('month-usage', energy(data.totalConsumptionKwh));
            showValue('month-cost', `${money(data.monthCostGhs)} estimated cost`);
            showValue('daily-usage', data.dailyConsumptionKwh === null ?
                'Not enough readings yet' : energy(data.dailyConsumptionKwh));
            showValue('credit', money(data.estimatedCreditGhs));
            const days = data.estimatedDaysRemaining;
            showValue('days-left', days === null ? 'Days remaining unavailable' :
                `${days} ${days === 1 ? 'day' : 'days'} left`);
            showValue('estimate-basis', days === null ? '' : `Based on ${data.daysBasedOn}`);

            const percent = data.budgetUsedPct;
            showValue('budget-used', percent === null ? 'No budget set' : `${numberFormat.format(percent)}%`);
            showValue('budget-target', percent === null ? '' : `of ${money(data.monthlyBudgetGhs)} used`);
            showValue('budget-projection', data.projectedMonthCostGhs === null ? '' :
                `Projected month cost: ${money(data.projectedMonthCostGhs)}`);
            if (percent !== null) {
                const progress = document.getElementById('budget-progress');
                progress.value = Math.min(100, Math.max(0, percent));
                progress.hidden = false;
            }

            document.getElementById('figures').hidden = false;
            for (const form of document.querySelectorAll('[data-manager-only]')) {
                form.hidden = data.householdRole !== 'manager';
            }
            const tracker = document.getElementById('tracker');
            if (tracker.hidden) {
                document.getElementById('monthlyBudgetGhs').value = data.monthlyBudgetGhs || '';
                document.getElementById('tariffGhsPerKwh').value = data.tariffGhsPerKwh || '';
                document.getElementById('saved-meter-id').value = data.meterId ?? '';
                tracker.hidden = false;
            }
        }

        let refreshVersion = 0;

        async function loadDashboard() {
            const version = ++refreshVersion;
            try {
                const { response, result } = await request('api/dashboard/summary.php');
                if (response.status === 401) {
                    window.location.replace('login.php');
                    return;
                }

                if (version !== refreshVersion) return;
                if (!response.ok || result.ok !== true) {
                    dashboardError.textContent = result.error || 'Could not load your energy figures.';
                    dashboardError.hidden = false;
                    return;
                }

                dashboardError.hidden = true;
                showDashboard(result.data);
            } catch {
                if (version !== refreshVersion) return;
                dashboardError.textContent = 'Could not load your energy figures. Refresh to try again.';
                dashboardError.hidden = false;
            } finally {
                dashboardStatus.hidden = true;
            }
        }

        for (const form of document.querySelectorAll('#tracker .tracker-form')) {
            const status = form.querySelector('.form-status');
            const button = form.querySelector('button');

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (button.disabled) return;

                const previousField = form.querySelector('[aria-invalid]');
                previousField?.removeAttribute('aria-invalid');
                previousField?.removeAttribute('aria-describedby');
                status.classList.remove('error');
                status.textContent = 'Saving…';
                button.disabled = true;

                try {
                    const endpoint = form.dataset.endpoint;
                    const { response, result } = await request(
                        `api/tracker/${endpoint}.php`, Object.fromEntries(new FormData(form))
                    );
                    if (response.status === 401) {
                        window.location.replace('login.php');
                        return;
                    }

                    if (!response.ok || result.ok !== true) {
                        status.classList.add('error');
                        status.textContent = result.error || 'Could not save your changes.';
                        const field = result.field && form.elements.namedItem(result.field);
                        if (field) {
                            status.id = `${endpoint}-error`;
                            field.after(status);
                            field.setAttribute('aria-invalid', 'true');
                            field.setAttribute('aria-describedby', status.id);
                            field.focus();
                        } else {
                            form.append(status);
                        }
                        return;
                    }

                    form.append(status);
                    if (endpoint === 'meter-id') {
                        form.elements.namedItem('meterId').value = result.data.meterId ?? '';
                        status.textContent = result.data.meterId === null ? 'Meter ID cleared.' : 'Meter ID saved.';
                        return;
                    }

                    if (endpoint !== 'budget') form.reset();
                    status.textContent = endpoint === 'meter-reading' ?
                        `Reading saved. ${energy(result.data.usedSinceLastKwh)} used since your last reading.` :
                        endpoint === 'top-up' ? 'Top-up saved.' : 'Budget and tariff saved.';
                    await loadDashboard();
                } catch {
                    form.append(status);
                    status.classList.add('error');
                    status.textContent = 'Could not confirm the save. Refresh to check your figures.';
                } finally {
                    button.disabled = false;
                }
            });
        }

        loadDashboard();
    </script>
</body>

</html>