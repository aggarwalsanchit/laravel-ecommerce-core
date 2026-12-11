(() => {
    'use strict';
    const root = document.getElementById('vendor-bank-check');
    if (!root) return;
    const form = root.closest('form'), input = form.elements.ifsc_code;
    const status = root.querySelector('[data-bank-status]');
    let timer, controller, sequence = 0;
    const show = (message, tone = 'muted') => { status.className = 'small text-' + tone; status.textContent = message; };
    function lookup() {
        clearTimeout(timer); controller?.abort(); const current = ++sequence;
        input.value = input.value.toUpperCase(); const code = input.value.trim();
        if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(code)) { show(code ? 'Enter an 11-character Indian IFSC.' : 'Enter IFSC to look up bank details.', code ? 'warning' : 'muted'); return; }
        show('Looking up IFSC…');
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const response = await fetch(root.dataset.url,{method:'POST',credentials:'same-origin',signal:controller.signal,headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.elements._token.value},body:JSON.stringify({ifsc_code:code})});
                if (!response.ok) throw new Error('lookup failed');
                const data = await response.json(); if (current !== sequence) return;
                if (data.status === 'found') {
                    // Do not silently overwrite previously saved banking details on page load.
                    for (const [field,value] of [['bank_name',data.bank],['bank_branch',data.branch],['bank_address',data.address]]) {
                        if (!form.elements[field].value.trim()) form.elements[field].value = value || '';
                    }
                    show(`IFSC found: ${data.bank} · ${data.branch}. Compare with your bank documents. Account ownership pending manual review.`, 'success');
                } else if (data.status === 'not_found') show('IFSC not found. Check the code.', 'danger');
                else show('Directory lookup unavailable. Manual bank review required.', 'warning');
            } catch (error) { if (current === sequence && error.name !== 'AbortError') show('IFSC lookup unavailable. Manual review required.', 'warning'); }
        },650);
    }
    input.addEventListener('input',lookup);
})();
