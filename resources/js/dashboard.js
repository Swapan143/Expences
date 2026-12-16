import Chart from 'chart.js/auto';

const palette = ['#0f766e', '#0e7490', '#b45309', '#9f1239', '#365314', '#1d4ed8', '#6d28d9', '#44403c', '#115e59', '#0f172a'];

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
                backgroundColor: '#0f766e',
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
