/* Normalize only recognized, single-purpose buttons in table Action columns. */
(() => {
 const root = document.querySelector('body.panel-admin main, body.panel-vendor main');
 if (!root) return;
 const map = {
  'view':['eye','primary'], 'view details':['eye','primary'], 'view order':['eye','primary'], 'view customer':['eye','primary'], 'view order details':['eye','primary'],
  'edit':['edit','success'], 'edit draft':['edit','success'], 'delete':['trash','danger'], 'remove':['trash','danger'], 'activate':['user-check','success'], 'deactivate':['user-x','warning'], 'approve':['check','success'], 'reject':['x','danger'], 'download':['download','info']
 };
 function scan(tables) {
  tables.forEach(table => {
   if(!root.contains(table))return;
   const header = table.tHead;
   if (!header || header.rows.length !== 1) return;
   const heads = Array.from(header.rows[0].cells);
   if (heads.some(c => c.colSpan !== 1 || c.rowSpan !== 1)) return;
   const cols = heads.map((c,i) => /^(actions?)$/i.test(c.textContent.trim()) ? i : -1).filter(i=>i>=0);
   if (!cols.length) return;
   Array.from(table.tBodies).forEach(body => Array.from(body.rows).forEach(row => {
    if (row.cells.length !== heads.length || Array.from(row.cells).some(c=>c.colSpan!==1 || c.rowSpan!==1)) return;
    cols.forEach(i => row.cells[i].querySelectorAll('a.btn,button.btn').forEach(btn => {
     if (btn.dataset.panelIconAction || btn.closest('table') !== table || btn.matches('.dropdown-toggle,[data-bs-toggle="dropdown"]')) return;
     const label = btn.textContent.replace(/\s+/g,' ').trim();
     const spec = map[label.toLowerCase()];
     if (!spec || Array.from(btn.children).some(el=>!el.matches('i'))) return;
     // Keep existing handlers, form semantics, hrefs and permission checks.
     btn.dataset.panelIconAction='1';
     btn.setAttribute('aria-label',btn.getAttribute('aria-label') || label);
     if (!btn.title) btn.title=label;
     const icon=document.createElement('i'); icon.className='ti ti-'+spec[0]; icon.setAttribute('aria-hidden','true');
     btn.replaceChildren(icon);
     for(const cls of Array.from(btn.classList)) if (/^btn-(?:(?:soft|outline)-)?(?:primary|secondary|success|danger|warning|info|light|dark)$/.test(cls)) btn.classList.remove(cls);
     btn.classList.add('btn-icon','btn-sm','btn-soft-'+spec[1]);
    }));
   }));
  });
 }
 let queued=false;const dirty=new Set();
 const observer=new MutationObserver(records=>{
  for(const r of records){
   const table=r.target.closest?.('table.table');if(table)dirty.add(table);
   for(const n of r.addedNodes){if(n.nodeType!==1)continue;if(n.matches('table.table'))dirty.add(n);n.querySelectorAll('table.table').forEach(t=>dirty.add(t));}
  }
  if(dirty.size&&!queued){queued=true;requestAnimationFrame(()=>{queued=false;const batch=[...dirty];dirty.clear();scan(batch);});}
 });
 scan(root.querySelectorAll('table.table'));observer.observe(root,{childList:true,subtree:true});
})();
