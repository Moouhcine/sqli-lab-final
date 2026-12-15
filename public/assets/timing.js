'use strict';

const duration = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const axisDuration = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 5 });

function timingStats(samples) {
    const values = samples.map(({ time }) => time).sort((a, b) => a - b);
    const middle = (values.length - 1) / 2;
    return {
        min: values[0],
        median: (values[Math.floor(middle)] + values[Math.ceil(middle)]) / 2,
        average: values.reduce((sum, value) => sum + value, 0) / values.length,
        max: values.at(-1),
    };
}

function drawTimingPlot(plot, samples, stats) {
    const scale = 10 ** Math.floor(Math.log10(Math.max(stats.max, 0.0001) / 4));
    const step = [1, 2, 2.5, 5, 10].find(multiplier => multiplier * scale * 4 >= stats.max) * scale;
    const height = step * 4;
    const trials = Number(plot.dataset.trials);
    const chart = document.createElement('div');
    chart.className = 'timing-chart';

    for (let index = 0; index <= 4; index++) {
        const tick = document.createElement('div');
        tick.className = 'timing-tick';
        tick.style.bottom = (index * 25) + '%';
        const label = document.createElement('span');
        label.textContent = axisDuration.format(index * step);
        tick.append(label);
        chart.append(tick);
    }
    for (let index = 0; index < trials; index++) {
        const label = document.createElement('span');
        label.className = 'timing-trial';
        label.style.left = ((index + 0.5) / trials * 100) + '%';
        label.textContent = index + 1;
        chart.append(label);
    }
    const median = document.createElement('div');
    median.className = 'timing-median';
    median.style.bottom = (stats.median / height * 100) + '%';
    chart.append(median);

    for (const { index, time } of samples) {
        const marker = document.createElement('span');
        marker.className = 'timing-marker';
        marker.style.left = ((index + 0.5) / trials * 100) + '%';
        marker.style.bottom = (time / height * 100) + '%';
        marker.title = 'Essai ' + (index + 1) + ' · ' + duration.format(time) + ' ms';
        chart.append(marker);
    }
    const legend = document.createElement('div');
    legend.className = 'timing-chart-legend';
    const unit = document.createElement('span');
    unit.textContent = 'Durée (ms)';
    const key = document.createElement('span');
    key.className = 'timing-median-key';
    key.textContent = 'Médiane';
    legend.append(unit, key);
    plot.replaceChildren(legend, chart);
    plot.hidden = false;
}

const serverPlot = document.querySelector('[data-timing-plot="server"]');
const serverSamples = Array.from(document.querySelectorAll('[data-timing-ms]'), (row, index) => ({
    index,
    time: Number(row.dataset.timingMs),
}));
if (serverSamples.length > 0) {
    drawTimingPlot(serverPlot, serverSamples, timingStats(serverSamples));
}

const timingPanel = document.querySelector('[data-timing-browser]');
const form = timingPanel.querySelector('form');
const button = form.querySelector('button');
const list = timingPanel.querySelector('[data-timing-samples]');
const summary = timingPanel.querySelector('[data-timing-summary]');
const browserPlot = timingPanel.querySelector('[data-timing-plot="browser"]');
timingPanel.hidden = false;

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;

    const id = form.elements.namedItem('id').value.trim();
    list.replaceChildren();
    list.hidden = true;
    browserPlot.hidden = true;
    button.disabled = true;
    summary.textContent = 'Mesures en cours…';
    const targetMode = form.elements.namedItem('target_mode').value;
    const url = '/activite8.php?' + new URLSearchParams({ mode: 'mesure', target_mode: targetMode, id });
    const samples = [];
    const trials = Number(browserPlot.dataset.trials);
    try {
        for (let index = 0; index < trials; index++) {
            const start = performance.now();
            const item = document.createElement('li');
            try {
                const response = await fetch(url, { cache: 'no-store', signal: AbortSignal.timeout(5000) });
                await response.text();
                if (response.ok) {
                    const time = performance.now() - start;
                    samples.push({ index, time });
                    item.textContent = duration.format(time) + ' ms';
                } else {
                    item.textContent = 'Mesure en échec (HTTP ' + response.status + ').';
                }
            } catch (error) {
                item.textContent = error.name === 'TimeoutError'
                    ? 'Délai de 5 secondes dépassé.'
                    : 'Erreur réseau.';
            }
            list.append(item);
            list.hidden = false;
        }
        if (samples.length === 0) {
            summary.textContent = 'Aucune mesure valide obtenue.';
            return;
        }
        const stats = timingStats(samples);
        drawTimingPlot(browserPlot, samples, stats);
        summary.textContent = samples.length + ' mesure(s) valide(s) sur ' + trials + ' · Minimum ' +
            duration.format(stats.min) + ' ms · Médiane ' + duration.format(stats.median) +
            ' ms · Moyenne ' + duration.format(stats.average) + ' ms.';
    } finally {
        button.disabled = false;
    }
});
