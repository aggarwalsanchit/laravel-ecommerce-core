(() => {
    'use strict';
    const root = document.getElementById('vendor-tax-check');
    if (!root) return;
    const form = root.closest('form');
    const pan = form.elements.pan_number, gst = form.elements.gst_number;
    const status = root.querySelector('[data-tax-status]');
    let timer, controller, revision = 0;
    const show = (message, tone = 'muted') => {
        status.className = 'small text-' + tone;
        status.textContent = message;
    };
    function check() {
        clearTimeout(timer);
        controller?.abort();
        const current = ++revision;
        pan.value = pan.value.toUpperCase(); gst.value = gst.value.toUpperCase();
        const p = pan.value.trim(), g = gst.value.trim();
        if (!/^[A-Z]{3}[ABCFGHLJPT][A-Z][0-9]{4}[A-Z]$/.test(p)) {
            show(p ? 'Enter a valid 10-character PAN.' : 'Enter PAN to check its format.', p ? 'danger' : 'muted'); return;
        }
        if (g && g.length !== 15) { show('PAN format valid. Complete the 15-character GSTIN.', 'warning'); return; }
        show('Checking PAN and tax details…');
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const response = await fetch(root.dataset.url, {method:'POST', credentials:'same-origin', signal:controller.signal, headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.elements._token.value}, body:JSON.stringify({pan_number:p,gst_number:g||null,gst_type:form.elements.gst_type.value||null,gst_registration_date:form.elements.gst_registration_date.value||null})});
                if (current !== revision) return;
                if (!response.ok) throw new Error('check failed');
                const data = await response.json();
                if (current !== revision) return;
                const errors = Object.values(data.errors || {});
                show(errors.length ? errors.join(' ') : `Valid PAN format · ${data.holder_type} · No duplicate found${g ? ' · GSTIN checksum and PAN match' : ''}. Identity review pending.`, errors.length ? 'danger' : 'success');
            } catch (error) {
                if (current === revision && error.name !== 'AbortError') show('Live duplicate check unavailable. Checks will run again when you save.', 'warning');
            }
        }, 650);
    }
    pan.addEventListener('input', check); gst.addEventListener('input', check);
    form.elements.gst_type.addEventListener('change', check); form.elements.gst_registration_date.addEventListener('change', check);
    if (pan.value) check();
})();
