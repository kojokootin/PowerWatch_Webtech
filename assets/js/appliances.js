import { request } from './api.js';

const endpoint = 'api/tracker/appliances.php';
const list = document.getElementById('appliance-list');
const listStatus = document.getElementById('appliance-list-status');
const form = document.getElementById('appliance-form');
const saveButton = form.querySelector('button');
const formStatus = document.getElementById('appliance-form-status');
const numberFormat = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 7 });

function showAppliance(appliance) {
    const item = document.createElement('li');
    item.textContent = `${appliance.name} · ${numberFormat.format(appliance.dailyKwh)} kWh/day`;
    list.prepend(item);
}

async function loadAppliances() {
    try {
        const { response, result } = await request(endpoint);
        if (response.status === 401) {
            window.location.replace('login.php');
            return;
        }
        if (!response.ok || !result.ok) {
            listStatus.textContent = result.error || 'Could not load appliances.';
            return;
        }

        for (const appliance of result.data.reverse()) showAppliance(appliance);
        listStatus.textContent = result.data.length ? '' : 'No appliances added yet.';
        saveButton.disabled = false;
    } catch {
        listStatus.textContent = 'Could not load appliances. Refresh to try again.';
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (saveButton.disabled) return;

    const previousField = form.querySelector('[aria-invalid]');
    previousField?.removeAttribute('aria-invalid');
    previousField?.removeAttribute('aria-describedby');
    formStatus.classList.remove('error');
    formStatus.textContent = 'Saving…';
    saveButton.disabled = true;

    try {
        const { response, result } = await request(endpoint, Object.fromEntries(new FormData(form)));
        if (response.status === 401) {
            window.location.replace('login.php');
            return;
        }
        if (!response.ok || !result.ok) {
            const field = form.elements.namedItem(result.field || '');
            if (field) {
                field.setAttribute('aria-invalid', 'true');
                field.setAttribute('aria-describedby', formStatus.id);
                field.focus();
            }
            formStatus.classList.add('error');
            formStatus.textContent = result.error || 'Could not save your appliance.';
            return;
        }

        showAppliance(result.data);
        listStatus.textContent = '';
        form.reset();
        formStatus.textContent = 'Appliance added.';
    } catch {
        formStatus.classList.add('error');
        formStatus.textContent = 'Could not confirm the save. Refresh to check your list.';
    } finally {
        saveButton.disabled = false;
    }
});

loadAppliances();
