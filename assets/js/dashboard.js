import { request } from './api.js';
import { showUsageChart } from './usage-chart.js';

const dashboardStatus = document.getElementById('loading');
const dashboardError = document.getElementById('dashboard-error');
const numberFormat = new Intl.NumberFormat('en-GH', {
    maximumFractionDigits: 2
});
const moneyFormat = new Intl.NumberFormat('en-GH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
});

const money = (value) => `GH₵${moneyFormat.format(value)}`;
const energyFormat = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 4 });
const energy = (value) => `${energyFormat.format(value)} kWh`;

function showValue(id, value) {
    const element = document.getElementById(id);
    element.textContent = value;
    element.hidden = value === '';
}

function showDashboard(data) {
    showValue('period', data.periodLabel);
    showValue('last-reading', data.lastUpdated ?
        `Latest reading: ${energy(data.lastReadingKwh)} on ${data.lastUpdated}` : '');
    showValue('month-usage', energy(data.totalConsumptionKwh));
    showValue('month-cost', `${money(data.monthCostGhs)} estimated cost`);
    showValue('daily-usage', data.dailyConsumptionKwh === null ?
        'Not enough readings yet' : energy(data.dailyConsumptionKwh));
    showValue('credit', money(data.estimatedCreditGhs));
    const days = data.estimatedDaysRemaining;
    showValue('days-left', days === null ? 'Days remaining unavailable' :
        `${days} ${days === 1 ? 'day' : 'days'} left`);
    showValue('estimate-basis', days === null ? '' : `Based on ${data.daysBasedOn}`);

    const percent = data.budgetUsedPct;
    showValue('budget-used', percent === null ? 'No budget set' : `${numberFormat.format(percent)}%`);
    showValue('budget-target', percent === null ? '' : `of ${money(data.monthlyBudgetGhs)} used`);
    showValue('budget-projection', data.projectedMonthCostGhs === null ? '' :
        `Projected month cost: ${money(data.projectedMonthCostGhs)}`);
    const progress = document.getElementById('budget-progress');
    progress.value = percent === null ? 0 : Math.min(100, Math.max(0, percent));
    progress.hidden = percent === null;

    document.getElementById('figures').hidden = false;
}

let requestVersion = 0;
let lastLoad = 0;

async function loadDashboard() {
    const version = ++requestVersion;
    lastLoad = Date.now();
    try {
        const { response, result } = await request('api/dashboard/summary.php');
        if (version !== requestVersion) return;
        if (response.status === 401) {
            window.location.replace('login.php');
            return;
        }
        if (!response.ok || result.ok !== true) {
            throw new Error(result.error || 'Could not load your energy figures.');
        }
        showDashboard(result.data);
        showUsageChart(result.data);
        dashboardError.hidden = true;
    } catch (error) {
        if (version !== requestVersion) return;
        dashboardError.textContent = error.message || 'Could not load your energy figures. Refresh to try again.';
        dashboardError.hidden = false;
    } finally {
        dashboardStatus.hidden = true;
    }
}

document.addEventListener('powerwatch:meter-update', loadDashboard);
window.setInterval(() => {
    if (!document.hidden && Date.now() - lastLoad >= 10000) loadDashboard();
}, 10000);
loadDashboard();
