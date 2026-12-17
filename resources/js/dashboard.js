import Chart from 'chart.js/auto';

const palette = ['#ea580c', '#fbbf24', '#9a3412', '#c2410c', '#f59e0b', '#7c2d12', '#fdba74', '#b45309', '#f97316', '#78350f'];

const monthly = document.getElementById('monthly-expense-chart');

if (monthly) {
    const data = JSON.parse(monthly.dataset.chart);

    new Chart(monthly, {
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
                y: { beginAtZero: true },
            },
        },
    });
}

const categories = document.getElementById('category-expense-chart');

if (categories) {
    const data = JSON.parse(categories.dataset.chart);

    new Chart(categories, {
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
                legend: { position: 'bottom' },
            },
        },
    });
}
