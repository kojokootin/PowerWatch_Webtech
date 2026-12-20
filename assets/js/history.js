import { request } from './api.js';

const filter = document.getElementById('history-filter');
const monthInput = document.getElementById('history-month');
const monthLabel = document.getElementById('history-month-label');
const used = document.getElementById('history-used');
const cost = document.getElementById('history-cost');
const toppedUp = document.getElementById('history-topped-up');
const table = document.getElementById('history-table');
const rows = document.getElementById('history-rows');
const status = document.getElementById('history-status');

const editor = document.getElementById('history-editor');
const editorTitle = document.getElementById('history-editor-title');
const editorStatus = document.getElementById('history-editor-status');
const dateLabel = document.getElementById('edit-date-label');
const valueLabel = document.getElementById('edit-value-label');
const cancel = document.getElementById('cancel-entry-edit');
const save = document.getElementById('save-entry');

const numbers = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 2 });
const cedis = new Intl.NumberFormat('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const money = (value) => `GH₵${cedis.format(value)}`;
const kwh = (value) => `${numbers.format(value)} kWh`;

let editing = null;
let busy = false;

async function historyApi(path, input) {
    const { response, result } = await request(`api/history/${path}`, input);
    if (response.status === 401) {
        window.location.replace('login.php');
    }
    if (!response.ok || !result.ok) {
        throw Object.assign(new Error(result.error || 'Could not load your history.'), { field: result.field });
    }

    return result.data;
}

function clearError() {
    const field = editor.querySelector('[aria-invalid]');
    field?.removeAttribute('aria-invalid');
    editorStatus.classList.remove('error');
    editorStatus.textContent = '';
}

function closeEditor() {
    editing = null;
    editor.hidden = true;
    editor.reset();
    clearError();
}

function openEditor(entry) {
    if (busy) return;
    clearError();
    editing = entry;
    const reading = entry.type === 'reading';

    editorTitle.textContent = reading ? 'Edit meter reading' : 'Edit top-up';
    dateLabel.textContent = reading ? 'Reading date' : 'Top-up date';
    valueLabel.textContent = reading ? 'Cumulative meter total (kWh)' : 'Amount (GH₵)';
    editor.elements.namedItem('date').value = entry.date;
    editor.elements.namedItem('value').value = entry.value;
    editor.elements.namedItem('note').value = entry.note ?? '';
    editor.hidden = false;
    editor.elements.namedItem('value').focus();
}

function cell(row, text, className) {
    const td = document.createElement('td');
    td.textContent = text;
    if (className) td.className = className;
    row.append(td);
    return td;
}

function entryRow(entry) {
    const row = document.createElement('tr');
    const reading = entry.type === 'reading';

    cell(row, entry.date);
    cell(row, reading ? 'Meter reading' : 'Top-up');
    cell(row, reading ? kwh(entry.value) : money(entry.value), 'numeric');
    cell(row, entry.note || '—', 'muted');
    cell(row, entry.source === 'simulated_meter' ? 'Simulated meter' : entry.source === 'reader' ? 'Smart reader' : 'Entered by hand', 'muted');

    const actions = document.createElement('td');
    actions.className = 'row-actions';

    // Only manual readings and top-ups can be edited or deleted.
    if (entry.type === 'reading' && entry.source !== 'manual') {
        actions.append(document.createTextNode('—'));
    } else {
        for (const [label, action] of [['Edit', openEditor], ['Delete', remove]]) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'subtle';
            button.textContent = label;
            button.setAttribute('aria-label', `${label} the ${reading ? 'reading' : 'top-up'} on ${entry.date}`);
            button.addEventListener('click', () => action(entry));
            actions.append(button);
        }
    }

    row.append(actions);
    return row;
}

function chosenMonth() {
    return monthInput.value ? `?month=${monthInput.value}` : '';
}

async function load(message) {
    const data = await historyApi(`entries.php${chosenMonth()}`);

    monthInput.value = data.month;
    monthLabel.textContent = `History · ${data.month}`;
    used.textContent = kwh(data.totals.usedKwh);
    cost.textContent = `${money(data.totals.costGhs)} estimated cost`;
    toppedUp.textContent = money(data.totals.toppedUpGhs);

    rows.replaceChildren(...data.entries.map(entryRow));
    table.hidden = data.entries.length === 0;
    status.textContent = message || (data.entries.length ? '' : 'Nothing recorded for this month.');
}

function setBusy(value) {
    busy = value;
    save.disabled = value;
    cancel.disabled = value;
    for (const button of rows.querySelectorAll('button')) button.disabled = value;
}

async function remove(entry) {
    const what = entry.type === 'reading' ? 'reading' : 'top-up';
    if (busy || !window.confirm(`Delete the ${what} on ${entry.date}?`)) return;

    setBusy(true);
    status.textContent = 'Deleting…';
    let deleted = false;
    try {
        await historyApi('delete-entry.php', { type: entry.type, id: entry.id });
        deleted = true;
        if (editing && editing.id === entry.id && editing.type === entry.type) closeEditor();
        await load('Entry deleted.');
    } catch (error) {
        status.textContent = deleted ? 'Entry deleted. Refresh to update the list.' : error.message;
    } finally {
        setBusy(false);
    }
}

editor.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy || !editing) return;
    clearError();
    setBusy(true);

    const values = Object.fromEntries(new FormData(editor));
    const reading = editing.type === 'reading';
    const input = reading
        ? { type: 'reading', id: editing.id, meterKwh: Number(values.value), readingDate: values.date, note: values.note }
        : { type: 'topup', id: editing.id, amountGhs: Number(values.value), topupDate: values.date, note: values.note };

    let saved = false;
    try {
        await historyApi('update-entry.php', input);
        saved = true;
        closeEditor();
        await load('Entry updated.');
    } catch (error) {
        editorStatus.classList.add('error');
        editorStatus.textContent = saved ? 'Entry saved. Refresh to update the list.' : error.message;

        // The API names its own fields, so map them back onto this form.
        const named = { meterKwh: 'value', amountGhs: 'value', readingDate: 'date', topupDate: 'date', note: 'note' };
        const field = error.field && editor.elements.namedItem(named[error.field] ?? error.field);
        if (field) {
            field.setAttribute('aria-invalid', 'true');
            field.focus();
        }
    } finally {
        setBusy(false);
    }
});

cancel.addEventListener('click', closeEditor);

filter.addEventListener('submit', (event) => event.preventDefault());

monthInput.addEventListener('change', async () => {
    closeEditor();
    status.textContent = 'Loading…';
    try {
        await load();
    } catch (error) {
        status.textContent = error.message;
    }
});

try {
    await load();
    setBusy(false);
} catch (error) {
    status.textContent = error.message;
}
