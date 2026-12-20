const canvas = document.getElementById('usage-chart');
const source = document.getElementById('usage-source');
const period = document.getElementById('usage-period');
const plot = document.getElementById('usage-plot');
const empty = document.getElementById('usage-empty');
const values = document.getElementById('usage-values');
const labels = [
    document.getElementById('usage-current'),
    document.getElementById('usage-previous')
];
const dayFormat = new Intl.DateTimeFormat('en-GH', { day: 'numeric', month: 'short', timeZone: 'UTC' });
const number = new Intl.NumberFormat('en-GH', { maximumFractionDigits: 4 });
const dayMillis = 86400000;
let summary;
let series = [];

function range(start, count, usage, end = Infinity) {
    return Array.from({ length: count }, (_, index) => {
        const date = new Date(start + index * dayMillis);
        const day = date.toISOString().slice(0, 10);
        return { date, value: date.getTime() <= end ? usage[day] ?? null : null };
    });
}

function updateSeries() {
    if (!summary) return;
    const reader = summary.applianceUsage.find((item) => item.id === source.value);
    const usage = reader?.days ?? summary.dailyUsage;
    const asOf = new Date(`${summary.usageAsOf}T00:00:00Z`);
    const year = asOf.getUTCFullYear();
    const month = asOf.getUTCMonth();
    const monthly = period.value === 'month';

    if (monthly) {
        const currentDays = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
        const previousDays = new Date(Date.UTC(year, month, 0)).getUTCDate();
        const length = Math.max(currentDays, previousDays);
        series = [
            range(Date.UTC(year, month, 1), length, usage, asOf.getTime()),
            range(Date.UTC(year, month - 1, 1), length, usage, Date.UTC(year, month, 0))
        ];
    } else {
        series = [
            range(asOf.getTime() - 6 * dayMillis, 7, usage),
            range(asOf.getTime() - 13 * dayMillis, 7, usage)
        ];
    }

    labels[0].textContent = monthly ? 'This month' : 'Last 7 days';
    labels[1].textContent = monthly ? 'Previous month' : 'Previous 7 days';
    document.getElementById('usage-comparison').textContent = labels[1].textContent + ' (kWh)';
    const hasData = series.some((line) => line.some((point) => point.value !== null));
    empty.hidden = hasData;
    empty.textContent = 'No recorded usage for this period yet.';
    plot.hidden = !hasData;
    if (!hasData) return;

    values.replaceChildren(...series[0].map((point, index) => {
        const previous = series[1][index];
        const row = document.createElement('tr');
        const cells = [
            dayFormat.format(point.date),
            point.value === null ? '—' : number.format(point.value),
            previous.value === null ? '—' : `${number.format(previous.value)} (${dayFormat.format(previous.date)})`
        ];
        for (const value of cells) {
            const cell = document.createElement('td');
            cell.textContent = value;
            row.append(cell);
        }
        return row;
    }).filter((row, index) => series.some((line) => line[index].value !== null)));
    draw();
}

function draw() {
    if (plot.hidden) return;
    const context = canvas.getContext('2d');
    if (!context) return;
    const { width, height } = canvas.getBoundingClientRect();
    if (width < 70 || height < 50) return;
    const ratio = window.devicePixelRatio || 1;
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    context.scale(ratio, ratio);
    const styles = getComputedStyle(canvas);
    const muted = styles.getPropertyValue('--muted');
    const colors = [styles.getPropertyValue('--green'), styles.getPropertyValue('--usage-comparison')];
    const left = 48, right = width - 14, top = 13, bottom = height - 28;
    const peak = Math.max(0.001, ...series.flatMap((line) => line.map((point) => point.value ?? 0)));
    const magnitude = 10 ** Math.floor(Math.log10(peak));
    const maximum = Math.ceil(peak / magnitude) * magnitude;
    const lastIndex = series[0].length - 1;
    const x = (index) => left + (right - left) * index / lastIndex;
    const y = (kwh) => bottom - (bottom - top) * kwh / maximum;

    context.font = '11px DM Sans, sans-serif';
    context.textBaseline = 'middle';
    context.textAlign = 'right';
    for (let index = 0; index <= 4; index++) {
        const tick = maximum * index / 4;
        context.strokeStyle = styles.getPropertyValue('--line');
        context.beginPath();
        context.moveTo(left, y(tick));
        context.lineTo(right, y(tick));
        context.stroke();
        context.fillStyle = muted;
        context.fillText(number.format(tick), left - 5, y(tick), left - 7);
    }

    const labelStep = Math.ceil(lastIndex / (width < 430 ? 3 : 6));
    context.textAlign = 'center';
    series[0].forEach(({ date }, index) => {
        if (index % labelStep === 0) {
            context.fillText(period.value === 'month' ? date.getUTCDate() : dayFormat.format(date), x(index), bottom + 15);
        }
    });

    [...series.keys()].reverse().forEach((seriesIndex) => {
        const points = series[seriesIndex];
        context.lineWidth = 2.5;
        context.lineJoin = 'round';
        context.strokeStyle = context.fillStyle = colors[seriesIndex];
        context.beginPath();
        let connected = false;
        points.forEach(({ value }, index) => {
            if (value === null) {
                connected = false;
                return;
            }
            if (connected) context.lineTo(x(index), y(value));
            else context.moveTo(x(index), y(value));
            connected = true;
        });
        context.stroke();
        points.forEach(({ value }, index) => {
            if (value === null) return;
            context.beginPath();
            context.arc(x(index), y(value), 3, 0, Math.PI * 2);
            context.fill();
        });
    });
}

export function showUsageChart(data) {
    summary = data;
    const selected = source.value;
    const choices = [['', 'Household meter'], ...data.applianceUsage.map(({ id, name }) => [id, name])];
    if (JSON.stringify(choices) !== JSON.stringify([...source.options].map(({ value, text }) => [value, text]))) {
        source.replaceChildren(...choices.map(([value, name]) => new Option(name, value)));
        if (choices.some(([id]) => id === selected)) source.value = selected;
    }
    updateSeries();
}

period.addEventListener('change', updateSeries);
source.addEventListener('change', updateSeries);
new ResizeObserver(draw).observe(canvas);
new MutationObserver(draw).observe(document.documentElement, { attributeFilter: ['data-theme'] });
