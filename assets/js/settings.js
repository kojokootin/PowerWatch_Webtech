import { request } from './api.js';

const budgetForm = document.getElementById('budget-form');
const budgetStatus = document.getElementById('budget-status');
const saveBudget = document.getElementById('save-budget');

const alertsForm = document.getElementById('alerts-form');
const alertsStatus = document.getElementById('alerts-status');
const saveAlerts = document.getElementById('save-alerts');

async function call(path, input) {
    const { response, result } = await request(`api/${path}`, input);
    if (response.status === 401) {
        window.location.replace('login.php');
    }
    if (!response.ok || !result.ok) {
        throw Object.assign(new Error(result.error || 'Could not reach your settings.'), { field: result.field });
    }

    return result.data;
}

function clearError(form, status) {
    const field = form.querySelector('[aria-invalid]');
    field?.removeAttribute('aria-invalid');
    status.classList.remove('error');
}

function showError(form, status, error) {
    status.classList.add('error');
    status.textContent = error.message;
    const field = error.field && form.elements.namedItem(error.field);
    if (field) {
        field.setAttribute('aria-invalid', 'true');
        field.focus();
    }
}

function fill(form, values) {
    for (const [name, value] of Object.entries(values)) {
        const field = form.elements.namedItem(name);
        if (field && value !== null && value !== undefined) {
            field.value = value;
        }
    }
}

async function load() {
    const data = await call('settings/get.php');

    fill(budgetForm, {
        monthlyBudgetGhs: data.monthlyBudgetGhs,
        tariffGhsPerKwh: data.tariffGhsPerKwh
    });
    fill(alertsForm, {
        usualTopUpGhs: data.usualTopUpGhs,
        usualTopUpDays: data.usualTopUpDays,
        lowCreditDays: data.lowCreditDays,
        budgetWarnPct: data.budgetWarnPct,
        readingReminderDays: data.readingReminderDays
    });

    budgetStatus.textContent = '';
    alertsStatus.textContent = 'These decide when the dashboard warns you.';
}

function numbersFrom(form) {
    const values = Object.fromEntries(new FormData(form));
    for (const key of Object.keys(values)) {
        values[key] = values[key] === '' ? null : Number(values[key]);
    }
    return values;
}

function connect(form, button, status, path, done) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError(form, status);
        button.disabled = true;
        status.textContent = 'Saving…';

        try {
            await call(path, numbersFrom(form));
            status.textContent = done;
        } catch (error) {
            showError(form, status, error);
        } finally {
            button.disabled = false;
        }
    });
}

connect(budgetForm, saveBudget, budgetStatus, 'tracker/budget.php', 'Budget and tariff saved.');
connect(alertsForm, saveAlerts, alertsStatus, 'settings/save.php', 'Alert settings saved.');

try {
    await load();
    saveBudget.disabled = false;
    saveAlerts.disabled = false;
} catch (error) {
    budgetStatus.classList.add('error');
    budgetStatus.textContent = error.message;
    alertsStatus.textContent = '';
}
