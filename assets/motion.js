(() => {
    'use strict';

    const revealSelector = [
        '.feed-header', '.question-day-card', '.daily-archive-link', '.post-card-reddit',
        '.post-full-reddit', '.comments-section-reddit', '.comment-card-reddit',
        '.daily-archive-item', '.weekly-recap-card', '.recap-stat-card', '.weekly-stat-card',
        '.weekly-highlight', '.daily-topic-card', '.poll-widget', '.subreddit-banner',
        '.messages-shell', '.messages-page-head', '.settings-section', '.sidebar-card',
        '.profile-card', '.profile-bio-card', '.profile-links-panel', '.ach-section',
        '.level-card', '.year-review-cta', '.empty-state-reddit', '.daily-empty',
        '.weekly-empty', '.year-empty', '.search-header', '.sub-card-reddit',
        '.user-card-reddit', '.donate-hero', '.donate-thanks', '.donate-wallets',
        '.donate-card', '.news-card', '.rules-section', '.portal-section', '.portal-card',
        '.portal-heading', '.year-block', '.year-hero', '.year-gift', '.year-letter'
    ].join(',');

    let observer = null;
    const prepared = new WeakSet();

    function prepareElement(element, observeNow) {
        if (!(element instanceof HTMLElement) || prepared.has(element)) return;
        if (element.closest('.mt-sidebar')) return;
        prepared.add(element);

        element.classList.add('motion-reveal');

        // Cascade siblings inside the same container instead of using a global counter.
        let index = 0;
        const parent = element.parentElement;
        if (parent) {
            const siblings = Array.from(parent.children).filter((child) => (
                child instanceof HTMLElement && (child === element || child.classList.contains('motion-reveal'))
            ));
            index = Math.max(0, siblings.indexOf(element));
        }
        element.style.setProperty('--motion-delay', `${Math.min(index, 7) * 60}ms`);

        // The right-hand cards slide in from the right edge on desktop.
        if (element.matches('.sidebar-card')) {
            element.style.setProperty('--motion-x', '18px');
            element.style.setProperty('--motion-y', '12px');
        }

        if (observer) {
            if (observeNow === false) {
                requestAnimationFrame(() => { observer.observe(element); });
            } else {
                observer.observe(element);
            }
        }

        element.addEventListener('transitionend', function onEnd(event) {
            if (event.target !== element || event.propertyName !== 'transform') return;
            element.style.willChange = 'auto';
            element.style.filter = 'none';
            // Reset the stagger delay so hover interactions stay instant afterwards.
            element.style.setProperty('--motion-delay', '0ms');
            element.removeEventListener('transitionend', onEnd);
        });
    }

    function setupReveals() {
        if (!('IntersectionObserver' in window)) return;

        document.documentElement.classList.add('motion-ready');

        observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('motion-visible');
                currentObserver.unobserve(entry.target);
            });
        }, { threshold: 0.07, rootMargin: '0px 0px -34px 0px' });

        const initial = document.querySelectorAll(revealSelector);
        initial.forEach((element) => prepareElement(element, false));

        // Newly inserted content (live comments, search results, chat, etc.) should animate too.
        if ('MutationObserver' in window) {
            let pending = [];
            let scheduled = false;
            const flush = () => {
                scheduled = false;
                const batch = pending;
                pending = [];
                batch.forEach((element) => prepareElement(element));
            };
            const mutationObserver = new MutationObserver((records) => {
                records.forEach((record) => {
                    record.addedNodes.forEach((node) => {
                        if (!(node instanceof HTMLElement)) return;
                        if (node.matches(revealSelector)) pending.push(node);
                        if (node.querySelectorAll) {
                            node.querySelectorAll(revealSelector).forEach((child) => pending.push(child));
                        }
                    });
                });
                if (!pending.length || scheduled) return;
                scheduled = true;
                requestAnimationFrame(flush);
            });
            mutationObserver.observe(document.body, { childList: true, subtree: true });
        }
    }

    function setupScrollEffects() {
        const root = document.documentElement;
        const bar = document.createElement('div');
        bar.className = 'mt-scroll-progress';
        bar.setAttribute('aria-hidden', 'true');
        const fill = document.createElement('span');
        bar.appendChild(fill);
        document.body.appendChild(bar);

        let frame = 0;
        const update = () => {
            frame = 0;
            const max = root.scrollHeight - window.innerHeight;
            const progress = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
            fill.style.transform = `scaleX(${progress.toFixed(4)})`;
            root.classList.toggle('mt-scrolled', window.scrollY > 8);
        };
        const schedule = () => {
            if (frame) return;
            frame = requestAnimationFrame(update);
        };

        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule, { passive: true });
        update();
    }

    function setupSmoothAnchors() {
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href*="#"]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const url = new URL(link.href, window.location.href);
            if (!url.hash || url.origin !== window.location.origin || url.pathname !== window.location.pathname || url.search !== window.location.search) return;
            let target;
            try { target = document.getElementById(decodeURIComponent(url.hash.slice(1))); } catch (_) { return; }
            if (!target) return;
            event.preventDefault();
            if (window.location.hash !== url.hash) history.pushState(null, '', url.hash);
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    function setupAnimatedChecks() {
        document.addEventListener('change', (event) => {
            const input = event.target;
            if (!(input instanceof HTMLInputElement) || !['checkbox', 'radio'].includes(input.type)) return;
            if (input.checked) {
                input.classList.remove('check-just-set');
                requestAnimationFrame(() => {
                    input.classList.add('check-just-set');
                    window.setTimeout(() => input.classList.remove('check-just-set'), 420);
                });
            }
        });
    }

    document.documentElement.classList.add('motion-ready');
    setupScrollEffects();
    setupReveals();
    setupSmoothAnchors();
    setupAnimatedChecks();
})();
