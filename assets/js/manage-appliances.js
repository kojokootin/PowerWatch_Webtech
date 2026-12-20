import { request } from './api.js';

const form = document.getElementById('manage-appliance');
const editorTitle = document.getElementById('appliance-editor-title');
const editorStatus = document.getElementById('appliance-editor-status');
const save = document.getElementById('save-appliance');
const cancel = document.getElementById('cancel-appliance-edit');
const cards = document.getElementById('managed-appliances');
const status = document.getElementById('appliance-manage-status');
const total = document.getElementById('appliance-total');
const detail = document.getElementById('appliance-total-detail');

const numbers = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 4 });
const cedis = new Intl.NumberFormat('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const money = (value) => `GH₵${cedis.format(value)}`;
let editingId = null;
let busy = false;

async function appliancesApi(action, input) {
    const { response, result } = await request(`api/appliances/${action}.php`, input);
    if (response.status === 401) {
        window.location.replace('login.php');
    }
    if (!response.ok || !result.ok) {
        throw Object.assign(new Error(result.error || 'Could not access appliances.'), { field: result.field });
    }

    return result.data;
}

function clearError() {
    const field = form.querySelector('[aria-invalid]');
    field?.removeAttribute('aria-invalid');
    field?.removeAttribute('aria-describedby');
    editorStatus.classList.remove('error');
    editorStatus.textContent = '';
}

function resetEditor() {
    editingId = null;
    form.reset();
    clearError();
    editorTitle.textContent = 'Add an appliance';
    save.textContent = 'Add appliance';
    cancel.hidden = true;
}

function edit(appliance) {
    if (busy) return;
    clearError();
    editingId = appliance.applianceId;
    for (const field of ['name', 'category', 'ratedPowerW', 'hoursPerDay', 'quantity']) {
        form.elements.namedItem(field).value = appliance[field];
    }
    editorTitle.textContent = 'Edit appliance';
    save.textContent = 'Save changes';
    cancel.hidden = false;
    form.elements.namedItem('name').focus();
}

function cardText(card, tag, className, value) {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = value;
    card.append(element);
}

function applianceCard(appliance) {
    const card = document.createElement('article');
    card.className = 'card';
    cardText(card, 'h3', '', appliance.name);
    cardText(card, 'p', 'muted', `${appliance.category} · ${numbers.format(appliance.ratedPowerW)} W × ${numbers.format(appliance.hoursPerDay)} h/day × ${appliance.quantity}`);
    cardText(card, 'p', 'appliance-cost', `${money(appliance.monthlyCostGhs)} per month`);
    cardText(card, 'p', 'muted', `${numbers.format(appliance.dailyKwh)} kWh/day · ${numbers.format(appliance.sharePct)}% of estimated cost`);

    const actions = document.createElement('div');
    actions.className = 'appliance-actions';
    for (const [label, action] of [['Edit', edit], ['Delete', remove]]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-secondary';
        button.textContent = label;
        button.setAttribute('aria-label', `${label} ${appliance.name}`);
        button.addEventListener('click', () => action(appliance));
        actions.append(button);
    }
    card.append(actions);
    return card;
}

async function loadAppliances(message) {
    const data = await appliancesApi('list');
    cards.replaceChildren(...data.appliances.map(applianceCard));
    total.textContent = `${money(data.totalMonthlyCostGhs)} per month`;
    total.hidden = false;
    detail.textContent = `${numbers.format(data.totalDailyKwh)} kWh/day at ${money(data.tariffGhsPerKwh)} per kWh`;
    status.textContent = message || (data.appliances.length ? '' : 'No appliances added yet.');
}

function setBusy(value) {
    busy = value;
    save.disabled = value;
    cancel.disabled = value;
    for (const button of cards.querySelectorAll('button')) button.disabled = value;
}

async function remove(appliance) {
    if (busy || !window.confirm(`Delete ${appliance.name}?`)) return;
    setBusy(true);
    status.textContent = 'Deleting…';
    let deleted = false;
    try {
        await appliancesApi('delete', { applianceId: appliance.applianceId });
        deleted = true;
        if (editingId === appliance.applianceId) resetEditor();
        await loadAppliances('Appliance deleted.');
    } catch (error) {
        status.textContent = deleted ? 'Appliance deleted. Refresh to update the list.' : error.message;
    } finally {
        setBusy(false);
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;
    clearError();
    setBusy(true);
    const input = Object.fromEntries(new FormData(form));
    if (editingId !== null) input.applianceId = editingId;

    let saved = false;
    try {
        await appliancesApi('save', input);
        saved = true;
        resetEditor();
        await loadAppliances(input.applianceId ? 'Appliance updated.' : 'Appliance added.');
    } catch (error) {
        editorStatus.classList.add('error');
        editorStatus.textContent = saved ? 'Appliance saved. Refresh to update the list.' : error.message;
        const field = error.field && form.elements.namedItem(error.field);
        if (field) {
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', editorStatus.id);
            field.focus();
        }
    } finally {
        setBusy(false);
    }
});

cancel.addEventListener('click', () => {
    resetEditor();
    form.elements.namedItem('name').focus();
});

try {
    await loadAppliances();
    setBusy(false);
} catch (error) {
    status.textContent = error.message;
}
