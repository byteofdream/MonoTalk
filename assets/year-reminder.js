/**
 * MonoTalk - напоминание об итогах года.
 * Показывается через 5 секунд после захода на сайт, закрывается крестиком
 * и не появляется повторно в рамках текущей сессии браузера.
 */
(function () {
    'use strict';

    var reminder = document.getElementById('yearReminder');
    var closeBtn = document.getElementById('yearReminderClose');
    if (!reminder) {
        return;
    }

    var STORAGE_KEY = 'mtYearReminderSeen';
    var DELAY_MS = 5000;
    var HIDE_MS = 360;

    function hasSeen() {
        try {
            return window.sessionStorage.getItem(STORAGE_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    function markSeen() {
        try {
            window.sessionStorage.setItem(STORAGE_KEY, '1');
        } catch (e) {
            // ignore
        }
    }

    if (hasSeen()) {
        reminder.hidden = true;
        return;
    }

    var showTimer = window.setTimeout(function () {
        reminder.hidden = false;
        markSeen();
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                reminder.classList.add('is-visible');
            });
        });
    }, DELAY_MS);

    function dismiss() {
        window.clearTimeout(showTimer);
        reminder.classList.remove('is-visible');
        reminder.classList.add('is-leaving');
        markSeen();
        window.setTimeout(function () {
            reminder.hidden = true;
            reminder.classList.remove('is-leaving');
        }, HIDE_MS);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', dismiss);
    }

    reminder.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            dismiss();
        }
    });
})();
