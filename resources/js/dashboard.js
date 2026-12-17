import Chart from 'chart.js/auto';

const palette = ['#3a4148', '#6b7280', '#9ca3af', '#4b5563', '#374151', '#d1d5db', '#1f2937', '#78716c', '#57534e', '#23272b'];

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
                backgroundColor: '#3a4148',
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
