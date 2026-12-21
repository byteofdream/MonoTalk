/**
 * MonoTalk - Левый Sidebar: открытие/закрытие, коллапс подписок, счётчик сообщений
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const body = document.body;
        const sidebar = document.getElementById('mtSidebar');
        const backdrop = document.getElementById('mtSidebarBackdrop');
        const toggle = document.getElementById('sidebarToggle');
        const closeBtn = document.getElementById('sidebarClose');

        if (!sidebar || !backdrop || !toggle) {
            return;
        }

        // Keep in sync with the sidebar transition in style.css
        const CLOSE_SLIDE_MS = 380;
        // Keep in sync with the backdrop / blur fade transition in style.css
        const CLOSE_FADE_MS = 430;

        let lastFocused = null;
        let slideTimer = null;
        let hideTimer = null;
        const focusableSelector = 'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])';

        function isOpen() {
            return body.classList.contains('sidebar-open');
        }

        function isClosing() {
            return body.classList.contains('sidebar-closing');
        }

        function clearCloseTimers() {
            window.clearTimeout(slideTimer);
            window.clearTimeout(hideTimer);
            slideTimer = null;
            hideTimer = null;
        }

        function openSidebar() {
            if (isOpen()) return;
            clearCloseTimers();
            lastFocused = document.activeElement;

            // Backdrop stays mounted while closing, so only reset it when fully hidden.
            if (backdrop.hidden) {
                backdrop.hidden = false;
            }
            body.classList.remove('sidebar-closing');

            // Force a style flush so opacity/backdrop-filter transitions start from 0.
            void backdrop.offsetWidth;

            body.classList.add('sidebar-open');
            sidebar.setAttribute('aria-hidden', 'false');
            toggle.setAttribute('aria-expanded', 'true');

            const focusTarget = sidebar.querySelector('.mt-sidebar-close');
            if (focusTarget) {
                window.setTimeout(function () {
                    focusTarget.focus();
                }, 110);
            }
        }

        function closeSidebar() {
            if (!isOpen()) return;
            clearCloseTimers();

            // Keep the backdrop blur and the page blur alive while the panel slides away.
            body.classList.add('sidebar-closing');
            body.classList.remove('sidebar-open');
            sidebar.setAttribute('aria-hidden', 'true');
            toggle.setAttribute('aria-expanded', 'false');

            slideTimer = window.setTimeout(function () {
                slideTimer = null;
                // The panel is off-screen now: start fading the backdrop + page blur out.
                body.classList.remove('sidebar-closing');

                hideTimer = window.setTimeout(function () {
                    hideTimer = null;
                    if (!isOpen()) {
                        backdrop.hidden = true;
                    }
                }, CLOSE_FADE_MS);
            }, CLOSE_SLIDE_MS);

            if (lastFocused && typeof lastFocused.focus === 'function') {
                window.setTimeout(function () {
                    if (!isOpen() && !isClosing()) {
                        lastFocused.focus();
                    }
                }, CLOSE_SLIDE_MS);
            }
        }

        toggle.addEventListener('click', openSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        backdrop.addEventListener('click', closeSidebar);

        document.addEventListener('keydown', function (event) {
            if (!isOpen()) return;

            if (event.key === 'Escape') {
                event.preventDefault();
                closeSidebar();
                return;
            }

            if (event.key === 'Tab') {
                const items = Array.from(sidebar.querySelectorAll(focusableSelector))
                    .filter(function (el) { return el.offsetParent !== null; });
                if (!items.length) return;
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        // Раскрывающийся список подписанных Subreddits
        const subToggle = document.getElementById('sidebarSubredditsToggle');
        const subPanel = document.getElementById('sidebarSubredditsPanel');
        if (subToggle && subPanel) {
            subToggle.addEventListener('click', function () {
                const expanded = subToggle.getAttribute('aria-expanded') === 'true';
                subToggle.setAttribute('aria-expanded', String(!expanded));
                subPanel.classList.toggle('is-open', !expanded);
            });
        }

        // Счётчик непрочитанных сообщений
        function updateMessageBadges(count) {
            count = Math.max(0, Number(count) || 0);
            document.querySelectorAll('[data-message-link]').forEach(function (link) {
                let badge = link.querySelector('[data-message-badge]');
                if (count > 0) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'mt-sidebar-badge';
                        badge.setAttribute('data-message-badge', '');
                        link.appendChild(badge);
                    }
                    badge.textContent = count > 99 ? '99+' : String(count);
                } else if (badge) {
                    badge.remove();
                }
            });
        }

        window.addEventListener('messages:unread', function (event) {
            updateMessageBadges(event.detail);
        });

        if (Number(body.dataset.currentUserId || 0) > 0) {
            const base = (body.dataset.baseUrl || '').replace(/\/+$/, '');

            async function refreshUnread() {
                try {
                    const res = await fetch(base + '/api/unread_messages.php', {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data && data.success && data.authenticated) {
                        updateMessageBadges(data.count);
                    }
                } catch (e) {
                    // Тихий сбой опроса — не мешаем пользователю
                }
            }

            window.setInterval(function () {
                if (!document.hidden) refreshUnread();
            }, 15000);

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) refreshUnread();
            });
        }
    });
})();
