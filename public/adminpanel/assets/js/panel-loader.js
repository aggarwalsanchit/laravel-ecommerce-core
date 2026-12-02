/* Admin and marketplace only. Never intercept, cancel, or repeat requests. */
(() => {
    'use strict';
    if (window.PanelLoader) return;
    const active = new Map();
    let showTimer = null, progressTimer = null, slowTimer = null, finishTimer = null;
    let navigationDone = null, progress = 0;
    function element() { return document.getElementById('panel-loader'); }
    function paint(value) {
        progress = value;
        const el = element(); if (!el) return;
        el.querySelector('.panel-loader-bar').style.width = value + '%';
        el.querySelector('.panel-loader-percent').textContent = '~' + Math.round(value) + '%';
    }
    function show() {
        const el = element(); if (!el || !el.hidden) return;
        clearTimeout(finishTimer); el.hidden = false;
        el.querySelector('.panel-loader-box').hidden = true;
        paint(8);
        progressTimer = setInterval(() => paint(Math.min(94, progress + Math.max(0.15, (94-progress)*0.07))), 140);
        slowTimer = setTimeout(() => { if (active.size) el.querySelector('.panel-loader-box').hidden = false; }, 900);
    }
    function render() {
        const el = element(); if (!el) return;
        if (!active.size) {
            clearTimeout(showTimer); showTimer = null;
            clearInterval(progressTimer); clearTimeout(slowTimer);
            if (!el.hidden) {
                paint(100); el.querySelector('.panel-loader-box').hidden = true;
                clearTimeout(finishTimer); finishTimer = setTimeout(() => { if (!active.size) el.hidden = true; }, 220);
            }
        } else {
            if (!el.hidden && progress === 100) { el.hidden = true; show(); }
            if (el.hidden && showTimer === null) showTimer = setTimeout(() => { showTimer = null; if(active.size) show(); }, 120);
        }
    }
    function begin(timeout = 120000, immediate = false) {
        const id = Symbol();
        const end = () => {
            if (!active.has(id)) return;
            clearTimeout(active.get(id)); active.delete(id); render();
        };
        active.set(id, setTimeout(end, timeout));
        if (immediate && element()) { clearTimeout(showTimer); showTimer = null; show(); }
        render();
        return end;
    }
    function reset() {
        for (const timer of active.values()) clearTimeout(timer);
        active.clear(); navigationDone = null; render();
    }
    function navigation() {
        if (navigationDone) navigationDone();
        navigationDone = begin(30000, true);
    }
    function local(value) {
        try { const url = new URL(value, document.baseURI); return url.origin === location.origin && /^https?:$/.test(url.protocol) ? url : null; }
        catch (_) { return null; }
    }
    function ignored(node) { return node.closest('[data-panel-loader="off"]'); }
    function download(url) { return /(?:^|\/)(?:download|export|receipt|statement)(?:[-/]|$)|\.(?:csv|pdf|xlsx|zip)$/i.test(url.pathname); }
    function ownTarget(target) { return !target || target.toLowerCase() === '_self'; }
    window.PanelLoader = Object.freeze({ begin, navigation });
    // Initial document and font readiness; a non-blocking progress indicator.
    const initialDone = begin(12000, true);
    const ready = () => {
        const fonts = document.fonts;
        if (!fonts || typeof fonts.load !== 'function') { initialDone(); return; }
        Promise.allSettled([fonts.load('400 20px tabler-icons'), fonts.ready]).then(initialDone);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true });
    else ready();
    // Do not hide the outgoing indicator while the next document is still loading.
    // Restore a clean state when returning from the browser back/forward cache.
    window.addEventListener('pageshow', event => { if (event.persisted) reset(); });
    window.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const a = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!a || ignored(a) || a.hasAttribute('download') || !ownTarget(a.target)) return;
        const toggle = a.getAttribute('data-bs-toggle');
        if (toggle && !['tooltip', 'popover'].includes(toggle)) return;
        const href = a.getAttribute('href');
        if (!href || href.startsWith('#')) return;
        const url = local(a.href);
        if (!url || download(url) || (url.hash && url.pathname === location.pathname && url.search === location.search)) return;
        // Window bubble phase runs after the existing delegated AJAX handlers.
        if (!event.defaultPrevented) navigation();
    });
    window.addEventListener('submit', event => {
        const form = event.target;
        const button = event.submitter;
        if (!(form instanceof HTMLFormElement) || ignored(form) || (button && ignored(button))) return;
        const target = button?.getAttribute('formtarget') || form.target;
        const action = button?.getAttribute('formaction') || form.action;
        const url = local(action);
        if (!ownTarget(target) || !url || download(url)) return;
        if ((button?.getAttribute('formmethod') || form.method).toLowerCase() === 'dialog') return;
        if (!event.defaultPrevented) navigation();
    });
    // XHR includes existing jQuery AJAX, without counting it twice.
    const requests = new WeakMap();
    const proto = window.XMLHttpRequest?.prototype;
    if (proto) {
        const open = proto.open, send = proto.send, setHeader = proto.setRequestHeader;
        proto.open = function (method, url, ...args) {
            const result = open.call(this, method, url, ...args);
            requests.set(this, { track: !!local(url) && args[0] !== false, quiet: false });
            return result;
        };
        proto.setRequestHeader = function (name, value) {
            const result = setHeader.call(this, name, value);
            if (String(name).toLowerCase() === 'x-panel-loader' && String(value).toLowerCase() === 'off' && requests.has(this)) requests.get(this).quiet = true;
            return result;
        };
        proto.send = function (...args) {
            const req = requests.get(this);
            if (!req?.track || req.quiet) return send.apply(this, args);
            const done = begin();
            this.addEventListener('loadend', done, { once: true });
            try { return send.apply(this, args); }
            catch (error) { this.removeEventListener('loadend', done); done(); throw error; }
        };
    }
    const nativeFetch = window.fetch;
    if (typeof nativeFetch === 'function') {
        window.fetch = function (input, init) {
            let track = false;
            try {
                const url = local(input instanceof Request ? input.url : input);
                const headers = new Headers(init?.headers ?? (input instanceof Request ? input.headers : undefined));
                track = !!url && headers.get('X-Panel-Loader')?.toLowerCase() !== 'off';
            } catch (_) { /* Leave native validation unchanged. */ }
            if (!track) return nativeFetch.apply(this, arguments);
            const done = begin();
            try { return nativeFetch.apply(this, arguments).then(value => { done(); return value; }, error => { done(); throw error; }); }
            catch (error) { done(); throw error; }
        };
    }
})();
