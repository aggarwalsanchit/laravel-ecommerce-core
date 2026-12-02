/* Mobile navigation remains visible without JavaScript. */
(() => {
    'use strict';
    const nav = document.getElementById('store-navigation');
    const toggle = document.getElementById('store-nav-toggle');
    if (!nav || !toggle) return;
    const mobile = window.matchMedia('(max-width:760px)');
    const setExpanded = expanded => {
        nav.dataset.collapsed = String(!expanded);
        toggle.setAttribute('aria-expanded', String(expanded));
    };
    const sync = () => { toggle.dataset.ready = 'true'; setExpanded(!mobile.matches); };
    sync(); mobile.addEventListener('change', sync);
    toggle.addEventListener('click', () => setExpanded(toggle.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobile.matches && toggle.getAttribute('aria-expanded') === 'true' && (nav.contains(document.activeElement) || document.activeElement === toggle)) {
            setExpanded(false); toggle.focus();
        }
    });
})();
