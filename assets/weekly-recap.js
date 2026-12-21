(function () {
    'use strict';
    document.querySelectorAll('[data-count-to]').forEach(function (node, index) {
        const target = Math.max(0, Number(node.dataset.countTo) || 0);
        const duration = 650;
        const start = performance.now() + index * 70;
        function frame(now) {
            const progress = Math.min(1, Math.max(0, (now - start) / duration));
            const eased = 1 - Math.pow(1 - progress, 3);
            node.textContent = String(Math.round(target * eased));
            if (progress < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    });
})();
