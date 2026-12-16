/**
 * MonoTalk - копирование крипто-адресов на странице поддержки проекта.
 */
(function () {
    'use strict';

    var buttons = document.querySelectorAll('[data-copy-address]');
    if (!buttons.length) {
        return;
    }

    function legacyCopy(text) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.top = '-1000px';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        var ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (e) {
            ok = false;
        }
        document.body.removeChild(area);
        if (!ok) {
            throw new Error('copy failed');
        }
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            try {
                legacyCopy(text);
                resolve();
            } catch (e) {
                reject(e);
            }
        });
    }

    Array.prototype.forEach.call(buttons, function (button) {
        var defaultLabel = button.getAttribute('data-label-default') || button.textContent;
        var copiedLabel = button.getAttribute('data-label-copied') || defaultLabel;
        var errorLabel = button.getAttribute('data-label-error') || defaultLabel;
        var timer = null;

        function setLabel(label, state) {
            button.textContent = label;
            if (state) {
                button.setAttribute('data-state', state);
            } else {
                button.removeAttribute('data-state');
            }
        }

        button.addEventListener('click', function () {
            var address = button.getAttribute('data-copy-address') || '';
            if (!address) {
                return;
            }
            if (timer) {
                window.clearTimeout(timer);
                timer = null;
            }

            copyText(address).then(function () {
                setLabel(copiedLabel, 'copied');
                timer = window.setTimeout(function () {
                    setLabel(defaultLabel, '');
                    timer = null;
                }, 2000);
            }, function () {
                setLabel(errorLabel, 'error');
                var code = document.getElementById(button.getAttribute('aria-describedby') || '');
                if (code && window.getSelection && document.createRange) {
                    var range = document.createRange();
                    range.selectNodeContents(code);
                    var selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                }
                timer = window.setTimeout(function () {
                    setLabel(defaultLabel, '');
                    timer = null;
                }, 2600);
            });
        });
    });
})();
