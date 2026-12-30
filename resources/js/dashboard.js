import Chart from 'chart.js/auto';

const palette = ['#ea580c', '#fbbf24', '#9a3412', '#c2410c', '#f59e0b', '#7c2d12', '#fdba74', '#b45309', '#f97316', '#78350f'];
const charts = [];

function themeColors() {
    const dark = document.documentElement.classList.contains('theme-dark');

    return {
        tick: dark ? '#a8a29e' : '#5f6f6d',
        grid: dark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.08)',
    };
}

function applyChartTheme(chart) {
    const { tick, grid } = themeColors();

    if (chart.options.scales?.x) {
        chart.options.scales.x.ticks.color = tick;
        chart.options.scales.y.ticks.color = tick;
        chart.options.scales.y.grid.color = grid;
    }

    if (chart.options.plugins?.legend?.labels) {
        chart.options.plugins.legend.labels.color = tick;
    }

    chart.update();
}

const { tick, grid } = themeColors();
const monthly = document.getElementById('monthly-expense-chart');

if (monthly) {
    const data = JSON.parse(monthly.dataset.chart);

    charts.push(new Chart(monthly, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Expenses',
                data: data.values,
                backgroundColor: '#ea580c',
                borderRadius: 6,
                maxBarThickness: 28,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                x: {
                    ticks: { color: tick },
                    grid: { display: false },
                },
                y: {
                    beginAtZero: true,
                    ticks: { color: tick },
                    grid: { color: grid },
                },
            },
        },
    }));
}

const categories = document.getElementById('category-expense-chart');

if (categories) {
    const data = JSON.parse(categories.dataset.chart);

    charts.push(new Chart(categories, {
        type: 'doughnut',
        data: {
            labels: data.labels,
            datasets: [{
                data: data.values,
                backgroundColor: data.labels.map((_, index) => palette[index % palette.length]),
                borderWidth: 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: tick },
                },
            },
        },
    }));
}

window.addEventListener('dem-theme-change', () => {
    charts.forEach(applyChartTheme);
});
