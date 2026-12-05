import Chart from 'chart.js/auto';

window.Chart = Chart;

Chart.defaults.color = '#a1a1aa';
Chart.defaults.borderColor = 'rgba(63, 63, 70, 0.45)';
Chart.defaults.font.family = "'Instrument Sans', ui-sans-serif, system-ui, sans-serif";

const currencyFormatter = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

function renderOrUpdateChart(canvasId, configBuilder) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) {
        return;
    }

    const existing = Chart.getChart(canvas);
    const nextConfig = configBuilder();

    if (existing) {
        existing.data.labels = nextConfig.data.labels;
        existing.data.datasets = nextConfig.data.datasets;
        existing.update();
        return;
    }

    new Chart(canvas, nextConfig);
}

function buildGroupsConfig(groups) {
    const labels = groups?.labels ?? [];
    const spent = groups?.spent ?? [];
    const limit = groups?.limit ?? [];

    const spentColors = spent.map((val, idx) => {
        const cap = Number(limit[idx] ?? 0);
        return cap > 0 && Number(val) > cap
            ? 'rgba(244, 63, 94, 0.85)'
            : 'rgba(99, 102, 241, 0.85)';
    });

    return {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Gastado',
                    data: spent,
                    backgroundColor: spentColors,
                    borderRadius: 6,
                    barPercentage: 0.75,
                },
                {
                    label: 'Presupuesto',
                    data: limit,
                    backgroundColor: 'rgba(63, 63, 70, 0.7)',
                    borderColor: 'rgba(113, 113, 122, 0.7)',
                    borderWidth: 1,
                    borderRadius: 6,
                    barPercentage: 0.75,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 14 },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${currencyFormatter.format(ctx.parsed.x ?? 0)}`,
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => `$${value}`,
                    },
                    grid: { color: 'rgba(63, 63, 70, 0.35)' },
                },
                y: {
                    grid: { display: false },
                },
            },
        },
    };
}

function buildQuincenaConfig(quincenaFlow) {
    return {
        type: 'bar',
        data: {
            labels: ['Q1 (Días 1–15)', 'Q2 (Días 16–fin)'],
            datasets: [
                {
                    label: 'Ingresos',
                    data: quincenaFlow?.income ?? [0, 0],
                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                    borderRadius: 6,
                },
                {
                    label: 'Ya pagado',
                    data: quincenaFlow?.paid ?? [0, 0],
                    backgroundColor: 'rgba(99, 102, 241, 0.85)',
                    borderRadius: 6,
                },
                {
                    label: 'Por pagar',
                    data: quincenaFlow?.pending ?? [0, 0],
                    backgroundColor: 'rgba(245, 158, 11, 0.85)',
                    borderRadius: 6,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 14 },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${currencyFormatter.format(ctx.parsed.y ?? 0)}`,
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => `$${value}`,
                    },
                    grid: { color: 'rgba(63, 63, 70, 0.35)' },
                },
                x: {
                    grid: { display: false },
                },
            },
        },
    };
}

function buildMonthlyConfig(monthlyTrend) {
    return {
        type: 'bar',
        data: {
            labels: monthlyTrend?.labels ?? [],
            datasets: [
                {
                    type: 'line',
                    label: 'Balance Neto',
                    data: monthlyTrend?.balance ?? [],
                    borderColor: '#818cf8',
                    backgroundColor: 'rgba(129, 140, 248, 0.2)',
                    borderWidth: 2.5,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#818cf8',
                    order: 0,
                },
                {
                    label: 'Ingresos',
                    data: monthlyTrend?.income ?? [],
                    backgroundColor: 'rgba(16, 185, 129, 0.78)',
                    borderRadius: 6,
                    order: 1,
                },
                {
                    label: 'Gastos',
                    data: monthlyTrend?.expenses ?? [],
                    backgroundColor: 'rgba(244, 63, 94, 0.75)',
                    borderRadius: 6,
                    order: 2,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 14 },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${currencyFormatter.format(ctx.parsed.y ?? 0)}`,
                    },
                },
            },
            scales: {
                y: {
                    ticks: {
                        callback: (value) => `$${value}`,
                    },
                    grid: { color: 'rgba(63, 63, 70, 0.35)' },
                },
                x: {
                    grid: { display: false },
                },
            },
        },
    };
}

let payloadObserver = null;

function syncDashboardCharts() {
    const payloadEl = document.getElementById('dashboard-charts-payload');
    if (!payloadEl || !payloadEl.dataset.charts) {
        return;
    }

    try {
        const data = JSON.parse(payloadEl.dataset.charts);
        renderOrUpdateChart('chart-groups', () => buildGroupsConfig(data.groups));
        renderOrUpdateChart('chart-quincena', () => buildQuincenaConfig(data.quincenaFlow));
        renderOrUpdateChart('chart-monthly', () => buildMonthlyConfig(data.monthlyTrend));

        if (!payloadObserver) {
            payloadObserver = new MutationObserver(() => syncDashboardCharts());
            payloadObserver.observe(payloadEl, { attributes: true, attributeFilter: ['data-charts'] });
        }
    } catch {
        // Ignore malformed chart payload
    }
}

window.FincabDashboardCharts = {
    sync: syncDashboardCharts,
};

document.addEventListener('DOMContentLoaded', () => {
    payloadObserver = null;
    syncDashboardCharts();
});

document.addEventListener('livewire:navigated', () => {
    if (payloadObserver) {
        payloadObserver.disconnect();
        payloadObserver = null;
    }
    syncDashboardCharts();
});

document.addEventListener('livewire:initialized', () => {
    syncDashboardCharts();
    if (window.Livewire?.hook) {
        window.Livewire.hook('morph.updated', () => syncDashboardCharts());
    }
});

// Global Online/Offline Event Dispatcher for Livewire
window.addEventListener('offline', () => {
    window.dispatchEvent(new CustomEvent('app:network-offline', { detail: { isOnline: false } }));
});

window.addEventListener('online', () => {
    window.dispatchEvent(new CustomEvent('app:network-online', { detail: { isOnline: true } }));
});
