import { request } from './api.js';

const form = document.getElementById('signup-form');
const status = document.getElementById('signup-error');
const button = form.querySelector('button[type="submit"]');
const numericFields = ['meterKwh', 'openingCreditGhs', 'usualTopUpGhs', 'usualTopUpDays'];
let invalidField;
let fieldDescription;

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;

    if (invalidField) {
        invalidField.removeAttribute('aria-invalid');
        if (fieldDescription === null) {
            invalidField.removeAttribute('aria-describedby');
        } else {
            invalidField.setAttribute('aria-describedby', fieldDescription);
        }
        invalidField = null;
    }

    status.textContent = '';
    button.before(status);
    button.disabled = true;

    try {
        const data = Object.fromEntries(new FormData(form));
        for (const name of numericFields) {
            data[name] = Number(data[name]);
        }

        const { response, result } = await request(form.action, data);
        if (response.ok && result.ok === true) {
            window.location.assign('dashboard.php');
            return;
        }

        invalidField = result.field && form.elements.namedItem(result.field);
        if (invalidField) {
            fieldDescription = invalidField.getAttribute('aria-describedby');
            const description = [fieldDescription, status.id].filter(Boolean).join(' ');
            invalidField.setAttribute('aria-describedby', description);
            invalidField.setAttribute('aria-invalid', 'true');
            invalidField.closest('.field').append(status);
            invalidField.focus();
        }
        status.textContent = result.error || 'Could not create your account. Please try again.';
    } catch {
        status.textContent = 'Could not reach PowerWatch. Please try again.';
    } finally {
        button.disabled = false;
    }
});
