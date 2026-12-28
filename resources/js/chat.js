const pane = document.getElementById('chat-messages');
const form = document.getElementById('chat-form');
const input = document.getElementById('chat-body');

if (pane && form && input) {
    let after = Number(form.dataset.after || 0);
    const pollUrl = form.dataset.poll;
    const token = form.querySelector('[name="_token"]')?.value || '';

    function clearEmpty() {
        pane.querySelector('.chat-empty')?.remove();
    }

    function bubble(message) {
        if (document.getElementById(`chat-message-${message.id}`)) {
            return;
        }

        clearEmpty();
        after = Math.max(after, Number(message.id));

        const article = document.createElement('article');
        article.id = `chat-message-${message.id}`;
        article.className = message.mine ? 'chat-bubble is-mine' : 'chat-bubble';

        if (! message.mine) {
            const meta = document.createElement('div');
            meta.className = 'chat-bubble-meta';
            meta.textContent = message.user_name;
            article.appendChild(meta);
        }

        const body = document.createElement('div');
        body.className = 'chat-bubble-body';
        body.textContent = message.body;
        article.appendChild(body);

        const time = document.createElement('div');
        time.className = 'chat-bubble-time';
        time.textContent = (message.created_at || '').slice(-5);
        article.appendChild(time);

        pane.appendChild(article);
        pane.scrollTop = pane.scrollHeight;
    }

    function poll() {
        if (! pollUrl) {
            return;
        }

        fetch(`${pollUrl}?after=${after}`, {
            headers: { Accept: 'application/json' },
        })
            .then((response) => (response.ok ? response.json() : Promise.reject()))
            .then((data) => {
                (data.messages || []).forEach(bubble);
            })
            .catch(() => {
                // Keep the open chat usable if a poll fails.
            });
    }

    form.addEventListener('submit', (event) => {
        const body = input.value.trim();

        if (body === '') {
            return;
        }

        event.preventDefault();
        input.value = '';

        fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ body }),
        })
            .then((response) => (response.ok ? response.json() : Promise.reject()))
            .then((data) => {
                if (data.message) {
                    bubble(data.message);
                }
            })
            .catch(() => {
                input.value = body;
            });
    });

    pane.scrollTop = pane.scrollHeight;
    window.setInterval(poll, 3000);
}
