<?php

header('Cache-Control: no-store');
require_once __DIR__ . '/includes/require-login.php';

$username = htmlspecialchars($currentUsername, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pageTitle = 'Record';
$activePage = 'tracker';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Record | PowerWatch</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/ewia-bridge.css">
    <link rel="stylesheet" href="tracker.css">
</head>
<body>
    <div class="app-shell">
        <?php include __DIR__ . '/includes/ewia-sidebar.php'; ?>
        <main class="main">
            <?php include __DIR__ . '/includes/ewia-header.php'; ?>
            <p id="ewiaShellStatus" class="form-status" role="status"></p>
        <div class="overview">
            <div>
                <p class="period">Keep your figures accurate</p>
            </div>
        </div>

        <p id="toast" class="toast" role="status" hidden></p>
        <p id="tracker-error" role="alert" hidden></p>
        <noscript><p>Enable JavaScript to record readings and top-ups.</p></noscript>

        <div class="forms">
            <section class="card">
                <h2>Meter reading</h2>
                <p id="lastReading" class="muted">Loading your last reading&hellip;</p>
                <form id="readingForm" novalidate>
                    <div class="field">
                        <label for="tr-kwh">Meter reading (kWh)</label>
                        <input id="tr-kwh" name="meterKwh" type="number" min="0" max="999999" step="0.01"
                               placeholder="e.g. 18995.00" required>
                        <p class="hint">The running total on your meter, not the credit.</p>
                    </div>
                    <div class="field">
                        <label for="tr-rdate">Date of this reading</label>
                        <input id="tr-rdate" name="readingDate" type="date" required>
                    </div>
                    <div class="field">
                        <label for="tr-rnote">Note <span class="optional">(optional)</span></label>
                        <input id="tr-rnote" name="note" type="text" maxlength="255" placeholder="e.g. Read in the morning">
                    </div>
                    <button class="btn" type="submit">Save reading</button>
                </form>
            </section>

            <section class="card">
                <h2>Top-up</h2>
                <p class="muted">This records what you paid. It does not buy credit.</p>
                <form id="topupForm" novalidate>
                    <div class="field">
                        <label for="tr-amount">Amount (GH&#8373;)</label>
                        <input id="tr-amount" name="amountGhs" type="number" min="0.01" max="2000" step="0.01"
                               placeholder="e.g. 50.00" required>
                    </div>
                    <div class="field">
                        <label for="tr-tdate">Date of top-up</label>
                        <input id="tr-tdate" name="topupDate" type="date" required>
                    </div>
                    <div class="field">
                        <label for="tr-tnote">Note <span class="optional">(optional)</span></label>
                        <input id="tr-tnote" name="note" type="text" maxlength="255" placeholder="e.g. Bought from vendor">
                    </div>
                    <button class="btn" type="submit">Save top-up</button>
                </form>
            </section>

            <section class="card">
                <h2>Budget and tariff</h2>
                <p class="muted">The tariff turns your kWh into cedis. The budget is what that cost is compared against.</p>
                <form id="budgetForm" novalidate>
                    <div class="field">
                        <label for="tr-budget">Monthly budget (GH&#8373;)</label>
                        <input id="tr-budget" name="monthlyBudgetGhs" type="number" min="10" max="5000" step="0.01"
                               placeholder="250.00" required>
                    </div>
                    <div class="field">
                        <label for="tr-tariff">Tariff (GH&#8373; per kWh)</label>
                        <input id="tr-tariff" name="tariffGhsPerKwh" type="number" min="0.1" max="10" step="0.01"
                               placeholder="e.g. 1.20" required>
                    </div>
                    <button class="btn" type="submit">Save budget and tariff</button>
                </form>
            </section>
        </div>
    </main>
    </div>

    <script type="module">
        import { api, formValues, withNumbers, showFieldError, clearFieldErrors, cedi, kwh, today, showToast } from "./assets/js/api.js";
        const trackerError = document.getElementById('tracker-error');

        /**
         * Wire one form to one endpoint. On success the page calls onSaved;
         * on failure the API's own message goes under the field it names.
         */
        function connectForm(formId, endpoint, numberFields, onSaved) {
            const form = document.getElementById(formId);
            const button = form.querySelector('button[type="submit"]');

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                clearFieldErrors(form);
                button.disabled = true;

                const result = await api(endpoint, withNumbers(formValues(form), numberFields));

                if (result.ok === true) {
                    onSaved(result.data, form);
                } else {
                    showFieldError(form, result.field, result.error);
                }

                button.disabled = false;
            });
        }

        /** Pre-fill the budget and tariff, and show the last reading, from the dashboard figures. */
        async function loadCurrentValues() {
            const result = await api('dashboard/summary.php');

            if (result.ok !== true) {
                trackerError.textContent = result.error;
                trackerError.hidden = false;
                return;
            }

            const figures = result.data;

            document.getElementById('tr-budget').value = Number(figures.monthlyBudgetGhs).toFixed(2);
            document.getElementById('tr-tariff').value = Number(figures.tariffGhsPerKwh).toFixed(2);

            document.getElementById('lastReading').textContent = figures.lastReadingKwh === null
                ? 'No reading recorded yet.'
                : 'Your last reading was ' + kwh(figures.lastReadingKwh) + ' on ' + figures.lastUpdated + '.';
        }

        document.getElementById('tr-rdate').value = today();
        document.getElementById('tr-tdate').value = today();
        loadCurrentValues();

        connectForm('readingForm', 'tracker/meter-reading.php', ['meterKwh'], (data, form) => {
            showToast(
                'Reading saved: ' + kwh(data.usedSinceLastKwh) + ' used over '
                + data.days + (data.days === 1 ? ' day.' : ' days.')
            );
            form.reset();
            document.getElementById('tr-rdate').value = today();
            loadCurrentValues();
        });

        connectForm('topupForm', 'tracker/top-up.php', ['amountGhs'], (data, form) => {
            showToast('Top-up of ' + cedi(data.amountGhs) + ' recorded.');
            form.reset();
            document.getElementById('tr-tdate').value = today();
        });

        connectForm('budgetForm', 'tracker/budget.php', ['monthlyBudgetGhs', 'tariffGhsPerKwh'], (data) => {
            showToast('Saved. Tariff is now ' + cedi(data.tariffGhsPerKwh) + ' per kWh.');
        });
    </script>
    <script type="module" src="assets/js/ewia-shell.js"></script>
</body>
</html>
