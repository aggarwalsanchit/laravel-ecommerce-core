/* Read-only, progressively enhanced directory tables. Existing routes, forms and handlers stay in place. */
(() => {
 'use strict';
 const root = document.querySelector('body:is(.panel-admin,.panel-vendor) main');
 if (!root || !window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) return;
 const scope = document.currentScript?.dataset.panelScope || location.pathname;
 const tables = new Map();
 const norm = s => (s || '').replace(/\s+/g,' ').trim().toLowerCase();
 const make = (tag, cls, text) => { const el=document.createElement(tag); if(cls)el.className=cls; if(text!==undefined)el.textContent=text; return el; };
 const icon = name => {const i=make('i','ti ti-'+name);i.setAttribute('aria-hidden','true');return i;};
 const btn = (label, name, cls='btn btn-sm btn-outline-primary') => {const b=make('button',cls);b.type='button';if(name)b.append(icon(name));b.append(document.createTextNode(' '+label));return b;};
 const interactive = 'a,button,input,select,textarea,label,summary,[role=button],[contenteditable], [data-bs-toggle], [onclick]';
 const dialog=make('dialog','panel-row-drawer'); dialog.id='panel-row-details-drawer'; dialog.setAttribute('aria-labelledby','panel-row-drawer-title');
 const header=make('div','panel-drawer-header'); const heading=make('h2','h5 mb-0','Details');heading.id='panel-row-drawer-title';
 const close=btn('','x','btn btn-sm btn-outline-secondary panel-drawer-close');close.setAttribute('aria-label','Close details');close.title='Close details';header.append(heading,close);
 const body=make('div','panel-drawer-body');const footer=make('div','panel-drawer-footer'); dialog.append(header,body,footer);document.body.append(dialog);
 let previousFocus=null;
 close.addEventListener('click',()=>dialog.close());
 dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});
 dialog.addEventListener('close',()=>{document.body.classList.remove('panel-drawer-open');if(previousFocus?.isConnected)previousFocus.focus({preventScroll:true});});
 function show(title,trigger){heading.textContent=title;body.replaceChildren();footer.replaceChildren();previousFocus=trigger||document.activeElement;if(!dialog.open){dialog.showModal();document.body.classList.add('panel-drawer-open');}close.focus();body.scrollTo({top:0,behavior:"instant"});}
 const actionHeader=s=>/^actions?$|^adjustment$|^moderation$/.test(s);
 const isSelection=h=>!!h.querySelector('input[type=checkbox]');
 const validRow=(row,n)=>row.cells.length===n&&Array.from(row.cells).every(c=>c.colSpan===1&&c.rowSpan===1);
 // Prefer recognizable business columns; use exact names to avoid hiding unrelated editable data.
 const recipes=[
  {test:h=>h.includes('user')&&h.includes('roles'), name:'User', keys:['user','roles','status']},
  {test:h=>h.includes('shop')&&h.includes('owner'), name:'Vendor', keys:['shop','owner','status','ready']},
  {test:h=>h.includes('staff')||h.includes('staff member'), name:'Staff', keys:['staff','staff member','role','status']},
  {test:h=>h.includes('order')&&h.includes('customer'), name:'Order', keys:['order','customer','amount','total','status']},
  {test:h=>h.includes('customer')&&h.includes('orders'), name:'Customer', keys:['customer','email','orders','status']},
  {test:h=>h.includes('code')&&h.includes('target'), name:'Discount', keys:['code','value','target','status']},
  {test:h=>h.includes('code')&&h.includes('uses'), name:'Discount', keys:['code','value','uses','status']},
  {test:h=>h.includes('product')&&h.includes('price'), name:'Product', keys:['product','price','stock','status','approval']},
  {test:h=>h.includes('product / sku'), name:'Inventory', keys:['product / sku','stock','shop']},
  {test:h=>h.includes('category')&&h.includes('parent category'), name:'Category', keys:['category','parent category','products','status']},
  {test:h=>h.includes('brand')&&h.includes('products'), name:'Brand', keys:['brand','products','status']},
  {test:h=>h.includes('color')&&h.includes('hex code'), name:'Color', keys:['color','name','hex code','status']},
  {test:h=>h.includes('size')&&h.includes('code'), name:'Size', keys:['size','code','status']},
  {test:h=>h.includes('attribute')&&h.includes('group'), name:'Attribute', keys:['attribute','type','group','status']},
  {test:h=>h.includes('group name'), name:'Attribute group', keys:['group name','attributes','status']},
  {test:h=>h.includes('permission name'), name:'Permission', keys:['permission name','guard','module']},
  {test:h=>h.includes('role name'), name:'Role', keys:['role name','users','guard']},
  {test:h=>h.includes('order / shop')&&h.includes('amount'), name:'Payment', keys:['order / shop','amount','method / gateway','paid on']},
  {test:h=>h.includes('attempt reference'), name:'Checkout attempt', keys:['attempt reference','amount','status']},
  {test:h=>h.includes('shop name'), name:'Shop', keys:['shop name','owner','status']},
  {test:h=>h.includes('date & time'), name:'Activity', keys:['date & time','action','module','entity']}
 ];
 function readCell(cell, extras=null){
  const statusSwitch=cell.querySelector('input[type=checkbox].toggle-status');
  if(statusSwitch)return statusSwitch.checked?'Active':'Inactive';
  const lines=[];let line='';const flush=()=>{const s=line.replace(/\s+/g,' ').trim();if(s)lines.push(s);line='';};
  const walk=node=>{
   if(node.nodeType===3){line+=node.nodeValue+' ';return;}
   if(node.nodeType!==1)return;
   if(node.matches('script,style,template,input,select,textarea,button,form,details,[hidden],[aria-hidden=true],.d-none,.visually-hidden,.panel-row-open')||node.style.display==='none')return;
   if(node.matches('br')){flush();return;}
   if(node.matches('.badge')&&/^\+\d+\s*(?:more)?$/i.test(node.textContent.trim())){
    const title=node.getAttribute('data-bs-original-title')||node.getAttribute('title');
    if(title&&extras){flush();extras.push({label:node.textContent.trim(),text:title});return;}
   }
   const block=node.matches('div,p,li,small,.badge,dd,dt,h1,h2,h3,h4,h5,h6');if(block)flush();
   for(const child of node.childNodes)walk(child);
   if(block)flush();
  };
  for(const node of cell.childNodes)walk(node);flush();return lines.join('\n');
 }
 function safeLink(a){if(!a||!a.matches('a[href]')||a.hasAttribute('onclick')||a.hasAttribute('data-method')||(a.hasAttribute('data-bs-toggle')&&a.getAttribute('data-bs-toggle')!=='tooltip')||a.hasAttribute('download'))return null;try{const u=new URL(a.getAttribute('href'),location.href);return u.origin===location.origin&&/^https?:$/.test(u.protocol)&&!a.getAttribute('href').startsWith('#')&&a.getAttribute('href').trim()?u.href:null;}catch{return null;}}

 function avatarSource(cell){
  if(!cell) return null;
  const img=cell.querySelector('img');
  if(img&&img.getAttribute('src')) return {type:'image',src:img.getAttribute('src'),alt:(img.getAttribute('alt')||'').trim()};
  const avatar=cell.querySelector('.avatar,.avatar-sm,.avatar-md,.rounded-circle,[class*=avatar]');
  const text=(avatar?.textContent||cell.textContent||'').replace(/\s+/g,' ').trim();
  const initials=(text.match(/[A-Za-z0-9]/g)||[]).slice(0,2).join('').toUpperCase();
  if(initials) return {type:'text',text:initials};
  return null;
 }
 function makeAvatarVisual(data, cls){
  const wrap=make('div',cls||'panel-drawer-visual');
  if(data?.type==='image' && data.src){const img=make('img');img.src=data.src;img.alt=data.alt||'';wrap.append(img);}
  else wrap.textContent=data?.text||'•';
  return wrap;
 }
 function compactLines(text){return (text||'').split('\n').map(v=>v.trim()).filter(Boolean);}
 function firstMeaningful(lines,title){return lines.find(line=>line && norm(line)!==norm(title) && line.length>1) || '';}
 function fieldIcon(label){
  const key=norm(label);
  if(/shop|store/.test(key)) return 'building-store';
  if(/owner|customer|user|staff/.test(key)) return 'user';
  if(/email|contact/.test(key)) return 'mail';
  if(/phone|mobile/.test(key)) return 'phone';
  if(/role/.test(key)) return 'shield';
  if(/permission/.test(key)) return 'key';
  if(/status|approval|ready/.test(key)) return 'circle-check';
  if(/profile|completion/.test(key)) return 'progress-check';
  if(/amount|value|price|total/.test(key)) return 'currency-rupee';
  if(/date|joined|paid/.test(key)) return 'calendar-event';
  if(/order/.test(key)) return 'shopping-cart';
  if(/slug|code|id/.test(key)) return 'hash';
  if(/address|location/.test(key)) return 'map-pin';
  return 'info-circle';
 }
 function card(label,value,extras,links){
  const article=make('article','panel-drawer-card');
  if((value||'').length>80 || (extras&&extras.length>0) || (links&&links.length>1)) article.classList.add('panel-drawer-card-wide');
  const title=make('h4','panel-drawer-card-title'); title.append(icon(fieldIcon(label)), document.createTextNode(' '+label));
  const text=make('div','panel-drawer-card-value'+(value?'':' is-empty'), value||'—');
  article.append(title,text);
  (extras||[]).forEach(extra=>{
   const group=make('details','panel-drawer-more');
   const summary=make('summary','',extra.label+' · Show more');
   const list=make('div','panel-drawer-more-items');
   extra.text.split(/,\s*/).filter(Boolean).forEach(item=>list.append(make('span','panel-drawer-item',item)));
   group.append(summary,list);
   group.addEventListener('toggle',()=>{summary.textContent=group.open?'Show less':extra.label+' · Show more';});
   article.append(group);
  });
  if((links||[]).length){
   const nav=make('div','panel-drawer-links');
   links.forEach(a=>{const l=make('a','',a.textContent.trim());l.href=safeLink(a);nav.append(l);});
   article.append(nav);
  }
  return article;
 }
 function openRow(state,row,trigger){
  if(!validRow(row,state.headers.length))return;
  show(state.recipe.name+' details',trigger);
  const identityCell=row.cells[state.identity];
  const identityLines=compactLines(readCell(identityCell));
  const title=identityCell.querySelector('.fw-semibold,strong,.fw-bold')?.textContent.trim() || identityLines.find(x=>x.length>1) || identityLines[0] || state.recipe.name;
  const subtitle=firstMeaningful(identityLines,title);
  const hero=make('section','panel-drawer-hero');
  const heroMedia=make('div','panel-drawer-hero-media');
  const primaryVisual=avatarSource(identityCell) || avatarSource(row.cells[state.headers.indexOf('shop')]) || avatarSource(row.cells[state.headers.indexOf('customer')]);
  heroMedia.append(makeAvatarVisual(primaryVisual,'panel-drawer-visual'));
  const secondaryIndex=state.headers.includes('owner')?state.headers.indexOf('owner'):(state.headers.includes('contact')?state.headers.indexOf('contact'):-1);
  const secondaryVisual=secondaryIndex>=0 ? avatarSource(row.cells[secondaryIndex]) : null;
  if(secondaryVisual && !(primaryVisual && secondaryVisual.type==='image' && primaryVisual.src===secondaryVisual.src)) heroMedia.append(makeAvatarVisual(secondaryVisual,'panel-drawer-avatar'));
  const heroCopy=make('div','panel-drawer-hero-copy');
  const heroTitle=make('h3','panel-drawer-hero-title',title);
  heroCopy.append(heroTitle);
  if(subtitle) heroCopy.append(make('p','panel-drawer-hero-subtitle',subtitle));
  const badgeWrap=make('div','panel-drawer-badges');
  const badgeFields=['status','ready','approval','profile','completion'];
  state.headers.forEach((h,i)=>{
   if(!h || !badgeFields.some(name=>h.includes(name))) return;
   const value=readCell(row.cells[i]).replace(/\s+/g,' ').trim();
   if(!value) return;
   const b=make('span','panel-drawer-badge');
   b.append(icon(fieldIcon(state.labels[i])), document.createTextNode(' '+state.labels[i]+': '+value));
   badgeWrap.append(b);
  });
  if(badgeWrap.childNodes.length) heroCopy.append(badgeWrap);
  hero.append(heroMedia,heroCopy);
  body.append(hero);

  const grid=make('section','panel-drawer-grid');
  state.headers.forEach((h,i)=>{
   if(state.actions.includes(i)||state.select.includes(i)||!h) return;
   const extras=[]; const value=readCell(row.cells[i],extras);
   if(i===state.identity && !extras.length && compactLines(value).length<=2) return;
   const links=Array.from(row.cells[i].querySelectorAll('a[href]:not(.btn)')).filter(a=>safeLink(a)&&a.textContent.trim());
   grid.append(card(state.labels[i], value, extras, links));
  });
  // Read only the payment data already rendered for this authorized row.
  const paymentDetails=row.querySelector('template[data-panel-payment-details]');
  if(paymentDetails){
   const heading=make('h3','h5 mb-1','Payment details');
   const paymentGrid=make('section','panel-drawer-grid');
   for(const term of paymentDetails.content.querySelectorAll('dl > dt')){
    const value=term.nextElementSibling;
    if(value?.tagName==='DD') paymentGrid.append(card(term.textContent.trim(),value.textContent.trim(),[],[]));
   }
   body.append(grid,heading,paymentGrid);
   const history=paymentDetails.content.querySelector('[data-panel-refund-history]');
   if(history){
    const records=Array.from(history.querySelectorAll(':scope > div, :scope > p')).map(el=>el.textContent.trim()).filter(Boolean);
    const historyCard=card('Recorded refund history',records.join('\n\n'),[],[]);
    body.append(historyCard);
   }
  }else body.append(grid);

  const destinations=new Set();
  for(const i of state.actions) for(const a of row.cells[i].querySelectorAll('a.btn[href]')){
   const label=norm(a.getAttribute('aria-label')||a.getAttribute('data-bs-original-title')||a.title||a.textContent);
   const view=a.querySelector('.ti-eye,.ti-eye-check')||/^view\b/.test(label);
   const edit=a.querySelector('.ti-edit,.ti-pencil')||/^edit\b/.test(label);
   const href=safeLink(a);
   if(!href||destinations.has(href)||(!view&&!edit)||a.matches('.disabled,[aria-disabled=true]')) continue;
   destinations.add(href);
   const l=make('a',view?'btn btn-primary':'btn btn-outline-primary');
   l.href=href; l.append(icon(view?'eye':'edit'), document.createTextNode(view?' View full details':' Edit'));
   footer.append(l);
  }
  const end=btn('Close','x','btn btn-outline-secondary'); end.addEventListener('click',()=>dialog.close()); footer.append(end);
 }
 function save(s){try{localStorage.setItem(s.key,JSON.stringify([...s.wanted]));}catch{}}
 function selectColumns(s){
  show('Customize columns',s.chooser);body.append(make('p','text-muted','Choose the fields to show. On narrower screens, extra fields move into the details drawer automatically.'));const controls=make('div','panel-column-options');
  const render=()=>{controls.replaceChildren();s.headers.forEach((h,i)=>{if(!h)return;const b=btn(s.labels[i],s.wanted.has(i)||s.required.has(i)?'check':'square','btn btn-outline-secondary panel-column-choice');b.setAttribute('aria-pressed',String(s.wanted.has(i)||s.required.has(i)));if(s.required.has(i)){b.disabled=true;b.title='Always visible';}else b.addEventListener('click',()=>{if(s.wanted.has(i))s.wanted.delete(i);else s.wanted.add(i);save(s);apply(s);render();controls.querySelectorAll('button')[s.headers.slice(0,i).filter(Boolean).length]?.focus();});controls.append(b);});};render();body.append(controls);
  const reset=btn('Restore defaults','refresh','btn btn-outline-secondary');reset.addEventListener('click',()=>{s.wanted=new Set(s.defaults);save(s);apply(s);render();});const done=btn('Done','check','btn btn-primary');done.addEventListener('click',()=>dialog.close());footer.append(reset,done);
 }
 function apply(s){
  const {table,headers,required,identity}=s;if(!table.isConnected)return;
  const rows=Array.from(table.tBodies).flatMap(b=>Array.from(b.rows));const n=headers.length;
  const width=s.region.clientWidth||table.parentElement.clientWidth||800;
  const maxActions=Math.max(1,...rows.filter(r=>validRow(r,n)).map(r=>s.actions.reduce((sum,i)=>sum+r.cells[i].querySelectorAll('.btn').length,0)));
  const actionWidth=Math.max(72,maxActions*38+Math.max(0,maxActions-1)*8+24);
  const desired=new Set([...required,...s.wanted]);const chosen=new Set(required);
  const colWidth=i=>s.select.includes(i)?38:s.actions.includes(i)?actionWidth:i===identity?(width<460?90:width<700?120:180):/status|approval|ready|stock|orders|products|uses|guard/.test(headers[i])?120:/price|amount|value|code|type/.test(headers[i])?110:145;
  let remaining=width-8-[...required].reduce((sum,i)=>sum+colWidth(i),0);
  const rank=[...s.priority,...headers.map((_,i)=>i)];for(const i of rank){if(chosen.has(i)||!desired.has(i))continue;if(remaining>=colWidth(i)){chosen.add(i);remaining-=colWidth(i);}}
  // Keep interactive fields visible even if an unusually narrow viewport needs a fallback scroll.
  for(const i of required)chosen.add(i);
  // Distribute remaining space across data columns, rather than giving it all to the identity.
  const flexible=[...chosen].filter(i=>!s.select.includes(i)&&!s.actions.includes(i));
  const spare=Math.max(0,width-8-[...chosen].reduce((sum,i)=>sum+colWidth(i),0));
  const extra=flexible.length?spare/flexible.length:0;
  table.style.setProperty('--panel-table-min', [...chosen].reduce((sum,i)=>sum+colWidth(i),0)+'px');
  const cells=Array.from(table.tHead.rows[0].cells);cells.forEach((c,i)=>{c.classList.toggle('panel-compact-hidden',!chosen.has(i));c.classList.toggle('panel-compact-selection',s.select.includes(i));c.classList.toggle('panel-compact-actions',s.actions.includes(i));c.classList.toggle('panel-compact-identity',i===identity);if(chosen.has(i)){c.style.setProperty('--panel-column-width',(colWidth(i)+(flexible.includes(i)?extra:0))+'px');}});
  rows.forEach(row=>{
   if(!validRow(row,n)){if(row.cells.length===1&&row.cells[0].colSpan>1)row.cells[0].colSpan=Math.max(1,chosen.size);return;}
   row.classList.add('panel-compact-row');Array.from(row.cells).forEach((c,i)=>{c.classList.toggle('panel-compact-hidden',!chosen.has(i));c.classList.toggle('panel-compact-selection',s.select.includes(i));c.classList.toggle('panel-compact-actions',s.actions.includes(i));c.classList.toggle('panel-compact-identity',i===identity);});
   const idcell=row.cells[identity];if(!idcell.querySelector('.panel-row-open')){const b=make('button','panel-row-open');b.type='button';b.title='Open '+s.recipe.name.toLowerCase()+' details';b.setAttribute('aria-label',b.title+': '+readCell(idcell).split('\n')[0]);b.textContent='Open details';idcell.append(b);}
  });
  const summaryText=`${chosen.size} of ${n} columns shown · click a row for details`;if(s.summary.textContent!==summaryText)s.summary.textContent=summaryText;
 }
 function configure(table,idx){
  if(tables.has(table)||!table.tHead||table.tHead.rows.length!==1||table.closest('.modal,[data-metric-select],.panel-row-drawer')||table.querySelector('[data-metric-group],colgroup'))return;
  const th=Array.from(table.tHead.rows[0].cells);if(th.length<5||th.some(c=>c.colSpan!==1||c.rowSpan!==1))return;
  const labels=th.map(h=>h.textContent.replace(/\s+/g,' ').trim());const headers=labels.map(norm);const select=th.map((h,i)=>isSelection(h)?i:-1).filter(i=>i>=0);const actions=headers.map((h,i)=>actionHeader(h)?i:-1).filter(i=>i>=0);
  let recipe=recipes.find(r=>r.test(headers));
  // Only enhance data tables, not variant editors or analytics/configuration grids.
  if(!recipe&&!actions.length)return;if(!recipe&&/create|edit|request-details/.test(location.pathname))return;
  const dataRows=Array.from(table.tBodies).flatMap(b=>Array.from(b.rows)).filter(r=>validRow(r,th.length));
  const controls='input:not([type=hidden]),select,textarea,button,form,summary,[contenteditable], [data-bs-toggle]:not([data-bs-toggle=tooltip])';
  // Never hide a column with live controls. Tables with inline editing outside actions are left intact.
  const liveColumns=new Set();
  for(const row of dataRows)for(const [i,c] of Array.from(row.cells).entries()){
   if(select.includes(i)||actions.includes(i))continue;
   const live=Array.from(c.querySelectorAll(controls));
   if(!live.length)continue;
   if(recipe?.name==='Product'&&headers[i]==='status'&&live.every(el=>el.matches('input[type=checkbox].toggle-status'))){liveColumns.add(i);continue;}
   return;
  }
  // Keep the product status switch visible even when the first result page is empty.
  if(recipe?.name==='Product'&&headers.includes('status'))liveColumns.add(headers.indexOf('status'));
  if(!recipe){const names=headers.filter((h,i)=>h&&!actions.includes(i)&&!select.includes(i)&&! /^(id|#|sr\.? no\.?|sr\.?|date|created|updated)$/.test(h));if(!names.length)return;recipe={name:'Record',keys:[names[0],...names.filter(h=>/status|amount|value|price|stock/.test(h)),...names.slice(1,3)]};}
  const identity=headers.indexOf(recipe.keys[0]);if(identity<0)return;
  const required=new Set([...select,...actions,...liveColumns,identity]);const priority=recipe.keys.map(k=>headers.indexOf(k)).filter(i=>i>=0);
  const defaults=priority.filter(i=>!required.has(i)).slice(0,4);
  const key='panel-compact-v1:'+scope+':'+idx+':'+headers.join('|');let wanted=new Set(defaults);try{const stored=JSON.parse(localStorage.getItem(key));if(Array.isArray(stored))wanted=new Set(stored.filter(i=>Number.isInteger(i)&&i>=0&&i<th.length&&!required.has(i)));}catch{}
  const region=table.closest('.table-responsive')||table.parentElement;
  const toolbar=make('div','panel-compact-toolbar');const summary=make('span','small text-muted');const chooser=btn('Columns','columns','btn btn-sm btn-outline-secondary');toolbar.append(summary,chooser);
  // Put controls outside the overflow region; existing AJAX replacement can remove the toolbar safely.
  region.before(toolbar);
  const s={table,region,headers,labels,actions,select,recipe,identity,required,priority,defaults,wanted,key,toolbar,summary,chooser,maxActions:Math.max(1,...dataRows.map(r=>actions.reduce((n,i)=>n+r.cells[i].querySelectorAll('.btn').length,0)))};
  tables.set(table,s);table.classList.add('panel-compact-table');table.dataset.panelRecord=recipe.name;chooser.addEventListener('click',()=>selectColumns(s));
  table.addEventListener('click',e=>{const row=e.target.closest('tbody tr.panel-compact-row');if(!row||row.closest('table')!==table)return;const opener=e.target.closest('.panel-row-open');if(!opener&&e.target.closest(interactive))return;if(!opener&&window.getSelection()?.toString())return;openRow(s,row,opener||row.cells[identity].querySelector('.panel-row-open'));});
  if(window.ResizeObserver){let lastWidth=region.clientWidth;s.resize=new ResizeObserver(()=>{const width=region.clientWidth;if(width!==lastWidth){lastWidth=width;dirty.add(table);schedule();}});s.resize.observe(region);}apply(s);
 }
 // Coalesce DOM changes and resize work, and refresh only affected tables.
 const dirty=new Set();let discover=true, queued=false;
 function scan(){
  // A removed record or column control cannot keep an obsolete drawer open.
  if(dialog.open && previousFocus && !previousFocus.isConnected)dialog.close();
  for(const [table,s] of tables){if(!root.contains(table)){s.resize?.disconnect();s.toolbar.remove();tables.delete(table);dirty.delete(table);}}
  for(const table of dirty){const s=tables.get(table);if(s)apply(s);}dirty.clear();
  if(discover){discover=false;Array.from(root.querySelectorAll('table.table')).forEach(configure);}
 }
 function schedule(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;scan();});}
 const observer=new MutationObserver(records=>{
  let changed=false;
  for(const r of records){
   const nodes=[...r.addedNodes,...r.removedNodes].filter(n=>n.nodeType===1&&!n.matches('.panel-row-open,.panel-compact-toolbar'));
   if(!nodes.length)continue;
   const table=r.target.closest?.('table.table');
   if(table){dirty.add(table);if(!tables.has(table))discover=true;changed=true;}
   if(nodes.some(n=>n.matches('table.table')||n.querySelector('table.table'))){discover=true;changed=true;}
  }
  if(changed)schedule();
 });
 scan();observer.observe(root,{childList:true,subtree:true});
 if(!window.ResizeObserver)window.addEventListener('resize',()=>{for(const table of tables.keys())dirty.add(table);schedule();},{passive:true});
})();
