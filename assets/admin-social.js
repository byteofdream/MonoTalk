(function () {
    'use strict';
    const form = document.getElementById('adminSocialForm');
    const status = document.getElementById('socialAdminStatus');

    async function send(payload) {
        const response = await fetch(form.dataset.endpoint, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.error || 'Could not save the topic');
        return data;
    }

    if (form) form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = document.getElementById('socialSaveButton');
        const payload = Object.fromEntries(new FormData(form).entries());
        if (button) button.disabled = true;
        if (status) { status.hidden = true; status.textContent = ''; }
        try {
            const result = await send(payload);
            window.location.href = result.redirect || 'admin.php?tab=social';
        } catch (error) {
            if (status) { status.textContent = error.message; status.hidden = false; }
        } finally {
            if (button) button.disabled = false;
        }
    });

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-delete-daily]');
        if (!button || !form) return;
        if (!window.confirm(document.documentElement.lang === 'ru' ? 'Удалить запланированную тему?' : 'Remove this scheduled topic?')) return;
        button.disabled = true;
        try {
            const result = await send({
                action: 'delete', date: button.dataset.date, type: button.dataset.type,
                _csrf: form.querySelector('[name="_csrf"]').value
            });
            window.location.href = result.redirect || 'admin.php?tab=social';
        } catch (error) {
            if (status) { status.textContent = error.message; status.hidden = false; }
            button.disabled = false;
        }
    });
})();
