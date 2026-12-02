/* Shared, progressive UI enhancements; never grant permissions or submit actions. */
(() => {
    'use strict';
    const ready = () => {
        const search = document.getElementById('searchModal');
        const input = document.getElementById('search-modal-input');
        const list = document.getElementById('panel-nav-results');
        const status = document.getElementById('panel-nav-status');
        if (search && input && list && status) {
            const entries = new Map();
            document.querySelectorAll('.side-nav a[href]').forEach(link => {
                const raw = link.getAttribute('href');
                if (!raw || raw.startsWith('#') || link.hasAttribute('data-bs-toggle')) return;
                let url;
                try { url = new URL(raw, location.href); } catch (_) { return; }
                if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
                const label = (link.querySelector('.menu-text')?.textContent || link.textContent).replace(/\s+/g, ' ').trim();
                const group = link.closest('.collapse')?.parentElement?.querySelector(':scope > a .menu-text')?.textContent?.trim() || '';
                if (label && !entries.has(url.href)) entries.set(url.href, {label, group, url: url.href});
            });
            const render = () => {
                const words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
                const matches = [...entries.values()].filter(item => words.every(word => (item.group + ' ' + item.label).toLowerCase().includes(word)));
                list.replaceChildren();
                matches.slice(0, 50).forEach(item => {
                    const anchor = document.createElement('a');
                    anchor.className = 'list-group-item list-group-item-action';
                    anchor.href = item.url;
                    anchor.textContent = item.group && item.group !== item.label ? item.group + ' / ' + item.label : item.label;
                    list.append(anchor);
                });
                status.textContent = matches.length ? `${Math.min(matches.length, 50)} of ${matches.length} matching pages` : 'No matching pages.';
            };
            input.addEventListener('input', render);
            search.addEventListener('shown.bs.modal', () => { input.value = ''; render(); input.focus(); });
            input.addEventListener('keydown', event => {
                if (event.key === 'ArrowDown') { const first = list.querySelector('a'); if (first) { event.preventDefault(); first.focus(); } }
                if (event.key === 'Enter') { const first = list.querySelector('a'); if (first) { event.preventDefault(); first.click(); } }
            });
            list.addEventListener('keydown', event => {
                if (!(event.target instanceof HTMLAnchorElement)) return;
                if (event.key === 'ArrowDown') { event.preventDefault(); event.target.nextElementSibling?.focus(); }
                if (event.key === 'ArrowUp') { event.preventDefault(); (event.target.previousElementSibling || input).focus(); }
            });
            document.addEventListener('keydown', event => {
                if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 'k' && window.bootstrap?.Modal) {
                    // Do not interrupt a separate modal's confirmation workflow.
                    if (document.querySelector('.modal.show:not(#searchModal), .swal2-container')) return;
                    event.preventDefault(); window.bootstrap.Modal.getOrCreateInstance(search).show();
                }
            });
        }
        const regions = [...document.querySelectorAll('main .table-responsive')];
        const check = region => {
            const overflowing = region.scrollWidth > region.clientWidth + 2;
            region.dataset.panelScrollable = String(overflowing);
            if (overflowing && !region.hasAttribute('tabindex')) { region.tabIndex = 0; region.dataset.panelTabindex = 'true'; }
            if (!overflowing && region.dataset.panelTabindex === 'true') { region.removeAttribute('tabindex'); delete region.dataset.panelTabindex; }
            if (overflowing && !region.hasAttribute('aria-label') && !region.hasAttribute('aria-labelledby')) {
                region.setAttribute('role', 'region');
                region.setAttribute('aria-label', (region.closest('.card')?.querySelector('.card-header h5,.card-title')?.textContent?.trim() || 'Data table') + ' — scroll horizontally for more columns');
            }
        };
        const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(entries => entries.forEach(entry => {
            const region = entry.target.matches('.table-responsive') ? entry.target : entry.target.closest('.table-responsive');
            if (region) check(region);
        })) : null;
        regions.forEach(region => { check(region); observer?.observe(region); const table = region.querySelector('table'); if (table) observer?.observe(table); });
        // Analytics column groups: view-only, no change to server query or table data.
        document.querySelectorAll('[data-metric-select]').forEach(select => {
            const table = document.getElementById(select.dataset.metricSelect);
            if (!table) return;
            const update = () => {
                table.querySelectorAll('[data-metric-group]').forEach(cell => { cell.hidden = select.value !== 'all' && !cell.dataset.metricGroup.split(' ').includes(select.value); });
                const empty = table.querySelector('[data-metric-empty]');
                if (empty) empty.colSpan = [...table.querySelectorAll('thead th')].filter(cell => !cell.hidden).length;
            };
            select.addEventListener('change', update); update();
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, {once:true}); else ready();
})();
