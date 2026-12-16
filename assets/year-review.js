/**
 * MonoTalk - открытие подарка на странице итогов года.
 * Без JS ссылка ведёт на ?open=1 и открывает итоги сразу.
 * Анимация запускается по явному клику пользователя и не отключается
 * системной настройкой prefers-reduced-motion.
 */
(function () {
    'use strict';

    var stage = document.getElementById('yearStage');
    var gift = document.getElementById('yearGift');
    var openBtn = document.getElementById('yearGiftOpen');
    var result = document.getElementById('yearResult');
    if (!stage || !gift || !openBtn || !result) {
        return;
    }
    if (stage.classList.contains('is-open')) {
        return;
    }

    var opening = false;
    // Сначала подарок трясётся, потом открывается, затем плавно появляются итоги.
    var SHAKE_MS = 520;
    var OPEN_MS = 460;

    function spawnConfetti() {
        var layer = document.createElement('div');
        layer.className = 'year-confetti';
        layer.setAttribute('aria-hidden', 'true');

        var colors = [
            'var(--profile-accent, var(--red))',
            '#d39a35',
            '#6f9bd1',
            'var(--text)'
        ];

        for (var i = 0; i < 26; i++) {
            var piece = document.createElement('span');
            piece.className = 'year-confetti-piece';
            piece.style.left = (Math.random() * 100).toFixed(2) + '%';
            piece.style.background = colors[i % colors.length];
            piece.style.animationDelay = (Math.random() * 0.35).toFixed(2) + 's';
            piece.style.animationDuration = (1.5 + Math.random() * 1.1).toFixed(2) + 's';
            piece.style.width = (6 + Math.random() * 6).toFixed(1) + 'px';
            piece.style.height = (8 + Math.random() * 8).toFixed(1) + 'px';
            piece.style.setProperty('--confetti-drift', (Math.random() * 160 - 80).toFixed(0) + 'px');
            piece.style.setProperty('--confetti-rotate', (Math.random() * 720 - 360).toFixed(0) + 'deg');
            layer.appendChild(piece);
        }

        document.body.appendChild(layer);
        window.setTimeout(function () {
            if (layer.parentNode) {
                layer.parentNode.removeChild(layer);
            }
        }, 3200);
    }

    function reveal() {
        if (opening) {
            return;
        }
        opening = true;

        var href = openBtn.getAttribute('href');

        function finish() {
            gift.classList.remove('is-shaking', 'is-opening');
            stage.classList.remove('is-shaking', 'is-opening');
            result.hidden = false;
            stage.classList.add('is-open');
            if (href && window.history && window.history.replaceState) {
                try {
                    window.history.replaceState(null, '', href);
                } catch (e) {
                    // ignore
                }
            }
            var heading = result.querySelector('.year-hero-title');
            if (heading) {
                heading.setAttribute('tabindex', '-1');
                try {
                    heading.focus({ preventScroll: true });
                } catch (e) {
                    heading.focus();
                }
            }
            spawnConfetti();
        }

        // 1. Подарок трясётся
        stage.classList.add('is-shaking');
        gift.classList.add('is-shaking');

        // 2. Крышка с бантом открываются
        window.setTimeout(function () {
            if (opening) {
                gift.classList.remove('is-shaking');
                stage.classList.remove('is-shaking');
                gift.classList.add('is-opening');
                stage.classList.add('is-opening');
            }
        }, SHAKE_MS);

        // 3. Итоги плавно выходят на место подарка
        window.setTimeout(finish, SHAKE_MS + OPEN_MS);
    }

    openBtn.addEventListener('click', function (event) {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        event.preventDefault();
        reveal();
    });
})();
