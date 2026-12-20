import { request } from './api.js';

const button = document.getElementById('demo-toggle');
const hour = document.getElementById('demo-hour');
const status = document.getElementById('demo-status');
const readings = document.getElementById('demo-readings');
const devices = document.getElementById('demo-appliances');
const power = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 2 });
const energy = new Intl.NumberFormat('en-GH', { minimumFractionDigits: 4, maximumFractionDigits: 6 });
let running = false;
let pending = false;
let timer;
let recent = [];

function setRunning(value, message) {
    running = value;
    button.textContent = running ? 'Pause simulation' : 'Start simulation';
    status.textContent = message;
    if (hour) hour.disabled = value || pending;
}

function showCoverageGraph(data) {
    recent = data.history ?? [...recent, {
        meterWatts: data.householdWatts, meterOnlyWatts: data.meterOnlyWatts, intervalMinutes: data.intervalMinutes
    }].slice(-12);
    const maximum = Math.max(1, ...recent.map(({ meterWatts }) => meterWatts));
    document.getElementById('demo-scale').textContent = `${power.format(maximum)} W`;
    document.getElementById('demo-bars').replaceChildren(...recent.map((sample, index) => {
        const uncovered = Math.min(sample.meterWatts, sample.meterOnlyWatts);
        const tracked = sample.meterWatts - uncovered;
        const bar = document.createElement('div');
        bar.className = 'meter-bar';
        bar.setAttribute('role', 'listitem');
        bar.setAttribute('aria-label', `Interval ${index + 1}, ${sample.intervalMinutes} minutes. Meter: ${power.format(sample.meterWatts)} watts. With readers: ${power.format(tracked)} watts.`);
        bar.title = bar.getAttribute('aria-label');
        for (const watts of [tracked, uncovered]) {
            const segment = document.createElement('span');
            segment.style.height = `${100 * watts / maximum}%`;
            bar.append(segment);
        }
        return bar;
    }));
    document.getElementById('demo-graph').hidden = recent.length === 0;
}

function showSample(data) {
    document.getElementById('demo-watts').textContent = `${power.format(data.householdWatts)} W`;
    document.getElementById('demo-meter').textContent = `${energy.format(data.cumulativeKwh)} kWh`;
    document.getElementById('demo-used').textContent = `${energy.format(data.usedKwh)} kWh`;
    document.getElementById('demo-time').textContent = `${power.format(data.elapsedMinutes)} simulated minutes recorded`;
    devices.replaceChildren(...data.appliances.map(({ name, watts }) => {
        const row = document.createElement('div');
        const label = document.createElement('dt');
        const value = document.createElement('dd');
        label.textContent = name;
        value.textContent = `${power.format(watts)} W`;
        row.append(label, value);
        return row;
    }));
    document.getElementById('demo-coverage').textContent = data.appliances.length === 0
        ? 'No appliance readers reported in this interval.'
        : `Power without an appliance reader: ${power.format(data.meterOnlyWatts)} W`;
    readings.hidden = false;
    showCoverageGraph(data);
}

async function getSample(input) {
    const { response, result } = await request('api/demo/sample.php', input);
    if (response.status === 401) window.location.replace('login.php');
    if (!response.ok || result.ok !== true) throw new Error(result.error || 'Could not load the appliance readings.');
    return result.data;
}

async function nextSample(minutes = 1) {
    if (pending) return;
    pending = true;
    if (hour) hour.disabled = true;
    try {
        showSample(await getSample({ minutes }));
        document.dispatchEvent(new Event('powerwatch:meter-update'));
        if (minutes === 60) status.textContent = 'One simulated hour of household meter use saved.';
    } catch (error) {
        setRunning(false, error.message);
    } finally {
        pending = false;
        if (hour) hour.disabled = running;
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

hour?.addEventListener('click', () => nextSample(60));

try {
    const previous = await getSample();
    if (previous) showSample(previous);
} catch (error) {
    status.textContent = error.message;
} finally {
    button.disabled = false;
    if (hour) hour.disabled = false;
}
