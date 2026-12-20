import { request } from './api.js';

const button = document.getElementById('demo-toggle');
const status = document.getElementById('demo-status');
const readings = document.getElementById('demo-readings');
const devices = document.getElementById('demo-appliances');
const integer = new Intl.NumberFormat('en-GH');
const energy = new Intl.NumberFormat('en-GH', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
let running = false;
let pending = false;
let timer;

function setRunning(value, message) {
    running = value;
    button.textContent = running ? 'Pause simulation' : 'Start simulation';
    status.textContent = message;
}

async function nextSample() {
    if (!running || pending) return;
    pending = true;

    try {
        const { response, result } = await request('api/demo/sample.php', {});
        if (response.status === 401) {
            window.location.replace('login.php');
            return;
        }
        if (!response.ok || result.ok !== true) {
            setRunning(false, result.error || 'Could not load a demo sample.');
            return;
        }

        const data = result.data;
        document.getElementById('demo-watts').textContent = `${integer.format(data.householdWatts)} W`;
        document.getElementById('demo-meter').textContent = `${energy.format(data.cumulativeKwh)} kWh`;
        document.getElementById('demo-used').textContent = `${energy.format(data.usedKwh)} kWh`;
        document.getElementById('demo-time').textContent = `${integer.format(data.elapsedMinutes)} simulated min`;

        const loads = { ...data.appliances, 'Other loads': data.unmeteredWatts };
        const rows = Object.entries(loads).map(([label, watts]) => {
            const item = document.createElement('div');
            const name = document.createElement('dt');
            const value = document.createElement('dd');
            name.textContent = label;
            value.textContent = `${integer.format(watts)} W`;
            item.append(name, value);
            return item;
        });
        devices.replaceChildren(...rows);
        readings.hidden = false;
    } catch {
        setRunning(false, 'The simulation connection dropped. Start it again to resume.');
    } finally {
        pending = false;
        if (running) timer = window.setTimeout(nextSample, 2000);
    }
}

button.addEventListener('click', () => {
    if (running) {
        window.clearTimeout(timer);
        setRunning(false, 'Simulation paused.');
        return;
    }

    setRunning(true, 'Simulation running. One simulated minute every two seconds.');
    nextSample();
});
