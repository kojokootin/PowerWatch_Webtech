import { request } from './api.js';

const message = document.getElementById('reader-message');
const pair = document.getElementById('pairForm');
const card = document.getElementById('readerCard');
const simulate = document.getElementById('simulate-form');
const unpair = document.getElementById('unpairBtn');
const number = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 3 });
const timestamp = new Intl.DateTimeFormat('en-GH', {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Africa/Accra'
});
let busy = false;

async function readerRequest(endpoint, input) {
    const { response, result } = await request(`api/reader/${endpoint}.php`, input);
    if (response.status === 401) window.location.replace('login.php');
    if (!response.ok || !result.ok) throw new Error(result.error || 'Could not reach the smart reader.');
    return result.data;
}

function setText(id, value) {
    document.getElementById(id).textContent = value;
}

async function loadStatus() {
    const data = await readerRequest('status');
    pair.hidden = data.connected || !data.canManage;
    unpair.hidden = !data.canManage;
    const memberNotice = document.getElementById('member-reader-notice');
    memberNotice.hidden = data.connected || data.canManage;
    card.hidden = !data.connected;
    if (!data.connected) return;

    setText('reader-code', data.deviceCode);
    setText('reader-connection', data.online ? 'Online' : data.lastSeenAt ? 'Offline' : 'Waiting for first report');
    document.getElementById('reader-warning').hidden = !data.offlineWarning;
    setText('reader-last-seen', data.lastSeenAt ? timestamp.format(new Date(data.lastSeenAt)) : 'No report yet');
    setText('reader-kwh', data.lastKwh === null ? 'Unavailable' : `${number.format(data.lastKwh)} kWh`);
    setText('reader-battery', data.batteryPct === null ? 'Unavailable' : `${data.batteryPct}%`);
    setText('reader-signal', data.signal ?? 'Unavailable');
    setText('reader-count', number.format(data.readingsToday));
}

async function act(endpoint, input, success) {
    if (busy) return;
    busy = true;
    for (const button of document.querySelectorAll('main button')) button.disabled = true;
    message.classList.remove('error');
    message.textContent = 'Working…';

    let result;
    try {
        result = await readerRequest(endpoint, input);
        await loadStatus();
        message.textContent = success(result);
    } catch (error) {
        message.classList.add('error');
        message.textContent = result ? `${success(result)} Refresh to update the reader card.` : error.message;
    } finally {
        busy = false;
        for (const button of document.querySelectorAll('main button')) button.disabled = false;
    }
}

pair.addEventListener('submit', (event) => {
    event.preventDefault();
    act('pair', Object.fromEntries(new FormData(pair)), () => 'Reader paired.');
});
simulate.addEventListener('submit', (event) => {
    event.preventDefault();
    act('simulate', Object.fromEntries(new FormData(simulate)),
        (data) => `${data.readingsAdded} readings added. Meter total: ${number.format(data.lastKwh)} kWh.`);
});
unpair.addEventListener('click', () => {
    if (window.confirm('Unpair this reader? Its saved readings will stay on your account.')) {
        act('unpair', {}, () => 'Reader unpaired.');
    }
});

try {
    await loadStatus();
    message.textContent = '';
} catch (error) {
    message.classList.add('error');
    message.textContent = error.message;
}
