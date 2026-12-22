/**
 * MonoTalk - клиентская часть MonoGate
 *
 * Клик по галочке запускает проверку: крутится спиннер,
 * запрос к api/monogate.php выдаёт HttpOnly-cookie,
 * после успеха рисуется зелёная галочка.
 */
(function () {
    'use strict';

    var MIN_CHECK_MS = 780;
    var isRo = document.documentElement.lang === 'ro';

    function wait(ms) {
        return new Promise(function (resolve) {
            setTimeout(resolve, ms);
        });
    }

    function getText(widget, key, fallback) {
        var value = widget.dataset['text' + key];
        return value || fallback || '';
    }

    function setState(widget, state, labelText) {
        var button = widget.querySelector('[data-monogate-button]');
        var label = widget.querySelector('[data-monogate-label]');

        widget.classList.remove('is-idle', 'is-checking', 'is-verified', 'is-error');
        widget.classList.add('is-' + state);
        widget.dataset.state = state;

        if (label && typeof labelText === 'string') {
            label.textContent = labelText;
        }
        if (button) {
            button.setAttribute('aria-checked', state === 'verified' ? 'true' : 'false');
            button.setAttribute('aria-busy', state === 'checking' ? 'true' : 'false');
        }
    }

    function requestVerification() {
        var token = (document.body && document.body.dataset.csrfToken) || '';
        var url = typeof apiUrl === 'function' ? apiUrl('api/monogate.php') : 'api/monogate.php';

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': token
            },
            body: JSON.stringify({ action: 'verify' })
        }).then(function (response) {
            return response.json().catch(function () {
                return null;
            }).then(function (json) {
                return !!(response.ok && json && json.success);
            });
        }).catch(function () {
            return false;
        });
    }

    async function verify(widget) {
        var state = widget.dataset.state;
        if (state === 'checking' || state === 'verified') {
            return;
        }

        setState(widget, 'checking', getText(widget, 'Checking', isRo ? 'Se verifică...' : 'Проверка...'));

        // Держим спиннер минимум MIN_CHECK_MS, чтобы проверка не «мигала».
        var minimum = wait(MIN_CHECK_MS);
        var ok = await requestVerification();
        await minimum;

        if (ok) {
            setState(widget, 'verified', getText(widget, 'Verified', isRo ? 'Verificare reușită' : 'Проверка пройдена'));
            widget.dispatchEvent(new CustomEvent('monogate:verified', { bubbles: true }));
            return;
        }

        setState(widget, 'error', getText(widget, 'Error', isRo ? 'Eroare la verificare' : 'Ошибка проверки'));
        widget.dispatchEvent(new CustomEvent('monogate:error', { bubbles: true }));
        setTimeout(function () {
            if (widget.dataset.state === 'error') {
                setState(widget, 'idle', getText(widget, 'Idle', ''));
            }
        }, 1200);
    }

    function reset(widget) {
        if (!widget) return;
        setState(widget, 'idle', getText(widget, 'Idle', ''));
    }

    function prompt(widget) {
        if (!widget) return;
        var button = widget.querySelector('[data-monogate-button]');
        widget.classList.remove('monogate-nudge');
        // Перезапуск CSS-анимации «подсказки».
        void widget.offsetWidth;
        widget.classList.add('monogate-nudge');
        setTimeout(function () {
            widget.classList.remove('monogate-nudge');
        }, 620);
        if (button && typeof button.focus === 'function') {
            button.focus({ preventScroll: false });
        }
    }

    function init() {
        document.querySelectorAll('[data-monogate]').forEach(function (widget) {
            if (widget.dataset.monogateReady === '1') return;
            widget.dataset.monogateReady = '1';

            var button = widget.querySelector('[data-monogate-button]');
            if (!button) return;
            button.addEventListener('click', function () {
                verify(widget);
            });
        });
    }

    window.MonoGate = {
        verify: verify,
        reset: reset,
        prompt: prompt,
        isVerified: function (widget) {
            return !!(widget && widget.dataset.state === 'verified');
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
