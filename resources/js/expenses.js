const $ = window.jQuery;

const results = document.getElementById('expense-results');
const form = document.getElementById('expense-filters');

function loadExpenses(url, updateHistory = true) {
    if (! results || ! $) {
        window.location.assign(url);

        return;
    }

    results.setAttribute('aria-busy', 'true');

    $.ajax({
        url,
        dataType: 'html',
    }).done((html) => {
        results.innerHTML = html;

        if (updateHistory) {
            window.history.pushState({}, '', url);
        }
    }).fail(() => {
        window.location.assign(url);
    }).always(() => {
        results.removeAttribute('aria-busy');
    });
}

form?.addEventListener('submit', (event) => {
    event.preventDefault();

    const action = form.getAttribute('action') || window.location.pathname;
    const params = new URLSearchParams(new FormData(form));

    loadExpenses(`${action}?${params.toString()}`);
});

results?.addEventListener('click', (event) => {
    const link = event.target.closest('.pagination a');

    if (! link) {
        return;
    }

    event.preventDefault();
    loadExpenses(link.href);
});

window.addEventListener('popstate', () => {
    if (results) {
        loadExpenses(window.location.href, false);
    }
});

document.getElementById('deleteExpenseModal')?.addEventListener('show.bs.modal', (event) => {
    const button = event.relatedTarget;

    if (! button) {
        return;
    }

    document.getElementById('deleteExpenseForm').action = button.getAttribute('data-delete-url');
    document.getElementById('deleteExpenseMessage').textContent =
        'Delete ' + button.getAttribute('data-expense-title') + '? This removes it from the list.';
});

document.getElementById('rejectExpenseModal')?.addEventListener('show.bs.modal', (event) => {
    const button = event.relatedTarget;

    if (! button) {
        return;
    }

    document.getElementById('rejectExpenseForm').action = button.getAttribute('data-reject-url');
    document.getElementById('rejectExpenseMessage').textContent =
        'Reject ' + button.getAttribute('data-expense-title') + '? It will not count as final spending.';
    document.getElementById('rejection_reason').value = '';
});
