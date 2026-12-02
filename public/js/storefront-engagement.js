(() => {
    'use strict';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrf) return;
    const send = (url, data) => {
        if (!url) return;
        // Same-origin only, normal CSRF-protected POST. Do not block navigation.
        try {
            if (new URL(url, location.href).origin !== location.origin) return;
            fetch(url, {method:'POST', credentials:'same-origin', keepalive:true,
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify(data)}).catch(() => {});
        } catch (_) {}
    };
    const click = event => {
        const link = event.target.closest?.('[data-engagement-event="product_click"]');
        if (link && (event.button === 0 || event.button === 1)) send(link.dataset.engagementUrl,{event:'product_click'});
    };
    document.addEventListener('click', click);
    document.addEventListener('auxclick', event => {if(event.button===1)click(event);});
    document.querySelectorAll('select[data-engagement-variant]').forEach(select => {
        let previous = select.value;
        select.addEventListener('change', () => {
            const current = select.value;
            if (current && current !== previous) send(select.dataset.engagementVariant,{event:'variant_select',variant_id:current,previous_variant_id:previous||null});
            previous = current;
        });
    });
    document.querySelectorAll('details[data-engagement-attribute]').forEach(details => {
        details.addEventListener('toggle', () => {if(details.open)send(details.dataset.engagementAttribute,{event:'attribute_click',attribute_row_id:details.dataset.attributeRow});});
    });
})();
