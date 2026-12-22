(function () {
    'use strict';

    function labels() {
        if (document.documentElement.lang === 'ro') return { votes: 'voturi', voters: 'participan\u021bi', choose: 'Alege mai \u00eent\u00e2i o op\u021biune.' };
        return document.documentElement.lang === 'ru'
            ? { votes: 'голосов', voters: 'участников', choose: 'Выберите вариант ответа.' }
            : { votes: 'votes', voters: 'voters', choose: 'Choose an option first.' };
    }

    function animateNumber(el, from, to, suffix, duration) {
        if (!el) return;
        const start = performance.now();
        const total = duration || 700;
        function tick(now) {
            const progress = Math.min(1, Math.max(0, (now - start) / total));
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(from + (to - from) * eased) + ' ' + suffix;
            if (progress < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    function animatePercent(el, value, duration) {
        if (!el) return;
        const to = Math.max(0, Math.min(100, Number(value) || 0));
        const start = performance.now();
        const total = duration || 780;
        el.textContent = '0%';
        function tick(now) {
            const progress = Math.min(1, Math.max(0, (now - start) / total));
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(to * eased) + '%';
            if (progress < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    function animateBars(entries) {
        // Two frames: first paint the 0% state, then animate to the target width.
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                entries.forEach(function (entry, index) {
                    const delay = index * 70;
                    window.setTimeout(function () {
                        entry.fill.style.width = entry.value + '%';
                        animatePercent(entry.percentEl, entry.value);
                    }, delay);
                });
            });
        });
    }

    function buildRow(option, index, text) {
        const row = document.createElement('div');
        row.className = 'poll-result';
        row.dataset.optionId = String(option.id);
        row.style.setProperty('--poll-delay', String(index));

        const label = document.createElement('div');
        label.className = 'poll-result-label';

        const title = document.createElement('span');
        title.textContent = option.text;

        const percent = document.createElement('strong');
        percent.textContent = '0%';

        label.append(title, percent);

        const track = document.createElement('div');
        track.className = 'poll-progress';
        const fill = document.createElement('span');
        fill.style.width = '0%';
        track.appendChild(fill);

        const votes = document.createElement('small');
        votes.textContent = String(option.votes) + ' ' + text.votes;

        row.append(label, track, votes);

        return {
            row: row,
            fill: fill,
            percentEl: percent,
            value: Math.max(0, Math.min(100, Number(option.percent) || 0))
        };
    }

    function celebrate(card) {
        card.classList.remove('is-voted');
        void card.offsetWidth;
        card.classList.add('is-voted');
        window.setTimeout(function () {
            card.classList.remove('is-voted');
        }, 1000);

        const layer = document.createElement('span');
        layer.className = 'poll-confetti';
        layer.setAttribute('aria-hidden', 'true');

        const total = 18;
        for (let i = 0; i < total; i++) {
            const piece = document.createElement('i');
            const angle = (Math.PI * 2 * i) / total + Math.random() * 0.45;
            const distance = 34 + Math.random() * 90;
            piece.style.setProperty('--tx', (Math.cos(angle) * distance).toFixed(1) + 'px');
            piece.style.setProperty('--ty', (Math.sin(angle) * distance - 14).toFixed(1) + 'px');
            piece.style.setProperty('--rot', Math.round(Math.random() * 520 - 260) + 'deg');
            piece.style.setProperty('--delay', Math.round(Math.random() * 90) + 'ms');
            piece.style.setProperty('--size', (4 + Math.random() * 6).toFixed(1) + 'px');
            if (i % 4 === 0) piece.style.setProperty('--piece', 'var(--red)');
            layer.appendChild(piece);
        }

        card.appendChild(layer);
        window.setTimeout(function () {
            layer.remove();
        }, 1400);
    }

    function hideForm(form) {
        if (!form || form.hidden) return;
        form.classList.add('is-leaving');
        window.setTimeout(function () {
            form.hidden = true;
            form.classList.remove('is-leaving');
        }, 240);
    }

    function syncSelection(card) {
        if (!card) return;
        card.querySelectorAll('.poll-option').forEach(function (option) {
            const input = option.querySelector('input');
            option.classList.toggle('is-selected', !!(input && input.checked));
        });
    }

    function paintResults(card, poll, options) {
        const opts = options || {};
        const panel = card.querySelector('[data-poll-results-panel]');
        const form = card.querySelector('[data-poll-form]');
        const count = card.querySelector('[data-poll-voter-count]');
        if (!panel) return;

        const text = labels();
        panel.hidden = false;

        // Retrigger the panel entrance even if results were already shown.
        panel.classList.remove('is-visible');
        void panel.offsetWidth;
        panel.classList.add('is-visible');

        panel.innerHTML = '';
        const entries = [];

        (poll.options || []).forEach(function (option, index) {
            const entry = buildRow(option, index, text);
            panel.appendChild(entry.row);
            entries.push(entry);
        });

        if (count) {
            animateNumber(count, 0, Math.max(0, Number(poll.voter_count) || 0), text.voters, 720);
        }

        if (poll.voted && !poll.allow_change && form && !form.hidden) {
            hideForm(form);
        }

        const error = card.querySelector('[data-poll-error]');
        if (error) error.hidden = true;

        animateBars(entries);

        if (opts.celebrate) celebrate(card);
    }

    function initServerResults(card) {
        const panel = card.querySelector('[data-poll-results-panel]');
        if (!panel || panel.hidden) return;

        const rows = Array.prototype.slice.call(panel.querySelectorAll('.poll-result'));
        const entries = [];

        rows.forEach(function (row, index) {
            row.style.setProperty('--poll-delay', String(index));
            const fill = row.querySelector('.poll-progress span');
            const percentEl = row.querySelector('.poll-result-label strong');
            if (!fill) return;
            const target = Number(String(fill.style.width || '').replace('%', '')) || 0;
            fill.style.width = '0%';
            if (percentEl) percentEl.textContent = '0%';
            entries.push({ fill: fill, percentEl: percentEl, value: Math.max(0, Math.min(100, target)) });
        });

        if (entries.length) animateBars(entries);

        const count = card.querySelector('[data-poll-voter-count]');
        if (count) {
            const match = String(count.textContent || '').match(/\d+/);
            if (match) {
                const total = Number(match[0]);
                count.textContent = '0 ' + labels().voters;
                animateNumber(count, 0, total, labels().voters, 720);
            }
        }
    }

    function shakeOnError(card) {
        if (!card) return;
        card.classList.remove('is-error');
        void card.offsetWidth;
        card.classList.add('is-error');
        window.setTimeout(function () {
            card.classList.remove('is-error');
        }, 520);
    }

    async function fetchState(card) {
        const url = (document.body.dataset.baseUrl || '/') + 'api/poll_state.php?post_id=' + encodeURIComponent(card.dataset.postId);
        const response = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.error || 'Unable to load results');
        return data.poll;
    }

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-poll-results]');
        if (!button) return;
        const card = button.closest('[data-poll-card]');
        if (!card) return;

        button.disabled = true;
        button.classList.add('is-loading');
        try {
            paintResults(card, await fetchState(card));
        } catch (error) {
            const output = card.querySelector('[data-poll-error]');
            if (output) {
                output.textContent = error.message;
                output.hidden = false;
            }
            shakeOnError(card);
        } finally {
            button.disabled = false;
            button.classList.remove('is-loading');
        }
    });

    document.addEventListener('submit', async function (event) {
        const form = event.target.closest('[data-poll-form]');
        if (!form) return;
        event.preventDefault();
        const card = form.closest('[data-poll-card]');
        const checked = Array.from(form.querySelectorAll('input[name="poll_option[]"]:checked, input[name="poll_option"]:checked'));
        const error = card.querySelector('[data-poll-error]');
        if (!checked.length) {
            if (error) {
                error.textContent = labels().choose;
                error.hidden = false;
            }
            shakeOnError(card);
            return;
        }

        const button = form.querySelector('.poll-submit');
        if (button) {
            button.disabled = true;
            button.classList.add('is-loading');
        }

        try {
            const response = await fetch((document.body.dataset.baseUrl || '/') + 'api/vote_poll.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': card.dataset.csrf || '' },
                body: JSON.stringify({ post_id: Number(card.dataset.postId), option_ids: checked.map(function (input) { return input.value; }) })
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.error || 'Unable to save your vote');
            paintResults(card, data.poll, { celebrate: true });
            syncSelection(card);
            if (button && data.poll && data.poll.voted) {
                const lang = document.documentElement.lang === 'ru';
                button.textContent = lang ? 'Изменить голос' : (document.documentElement.lang === 'ro' ? 'Modific\u0103 votul' : 'Update vote');
            }
        } catch (errorValue) {
            if (error) {
                error.textContent = errorValue.message;
                error.hidden = false;
            }
            shakeOnError(card);
        } finally {
            if (button) {
                button.disabled = false;
                button.classList.remove('is-loading');
            }
        }
    });

    document.addEventListener('change', function (event) {
        const input = event.target;
        if (!(input instanceof HTMLInputElement)) return;
        if (input.type !== 'radio' && input.type !== 'checkbox') return;
        const card = input.closest('[data-poll-card]');
        if (!card) return;
        syncSelection(card);
    });

    // Initial state: selected options + animated server-rendered results.
    document.querySelectorAll('[data-poll-card]').forEach(function (card) {
        syncSelection(card);
        initServerResults(card);
    });
})();
