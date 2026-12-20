import { request } from './api.js';

const tracker = document.getElementById('tracker');
const trackerStatus = document.getElementById('tracker-status');
const figures = document.getElementById('tracker-figures');
const number = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 2 });
const cedis = new Intl.NumberFormat('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const energy = (value) => `${number.format(value)} kWh`;
let refreshVersion = 0;

async function loadTracker() {
    const version = ++refreshVersion;
    try {
        const { response, result } = await request('api/dashboard/summary.php');
        if (response.status === 401) {
            window.location.replace('login.php');
            return;
        }
        if (version !== refreshVersion) return;
        if (!response.ok || result.ok !== true) {
            throw new Error(result.error || 'Could not load your meter settings.');
        }

        const data = result.data;
        document.getElementById('tracker-last-reading').textContent =
            data.lastReadingKwh === null ? 'No reading saved' : energy(data.lastReadingKwh);
        document.getElementById('tracker-credit').textContent = `GH₵${cedis.format(data.estimatedCreditGhs)}`;
        document.getElementById('tracker-budget').textContent =
            data.budgetUsedPct === null ? 'No budget set' : `${number.format(data.budgetUsedPct)}%`;
        for (const form of tracker.querySelectorAll('[data-manager-only]')) {
            form.hidden = data.householdRole !== 'manager';
        }

        if (tracker.hidden) {
            document.getElementById('monthlyBudgetGhs').value = data.monthlyBudgetGhs || '';
            document.getElementById('tariffGhsPerKwh').value = data.tariffGhsPerKwh || '';
            document.getElementById('saved-meter-id').value = data.meterId ?? '';
        }

        figures.hidden = false;
        tracker.hidden = false;
        trackerStatus.hidden = true;
    } catch (error) {
        if (version !== refreshVersion) return;
        trackerStatus.textContent = error.message || 'Could not refresh your meter settings.';
        trackerStatus.hidden = false;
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
        if (previousField) {
            const remaining = (previousField.getAttribute('aria-describedby') || '').split(/\s+/)
                .filter((id) => id && id !== status.id);
            if (remaining.length) previousField.setAttribute('aria-describedby', remaining.join(' '));
            else previousField.removeAttribute('aria-describedby');
        }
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
                    field.setAttribute('aria-describedby',
                        [field.getAttribute('aria-describedby'), status.id].filter(Boolean).join(' '));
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
                await loadTracker();
                return;
            }

            if (endpoint !== 'budget') form.reset();
            status.textContent = endpoint === 'meter-reading' ?
                `Reading saved. ${energy(result.data.usedSinceLastKwh)} used since your last reading.` :
                endpoint === 'top-up' ? 'Top-up saved.' : 'Budget and tariff saved.';
            await loadTracker();
        } catch {
            form.append(status);
            status.classList.add('error');
            status.textContent = 'Could not confirm the save. Refresh to check your figures.';
        } finally {
            button.disabled = false;
        }
    });
}

loadTracker();
