(() => {
 'use strict';
 let pending;
 async function refresh(form){
  pending?.abort();const controller=new AbortController();pending=controller;
  const scope=form.querySelector('#wholesale-scope'),area=form.querySelector('#wholesale-target-area'),search=form.querySelector('#wholesale-search'),target=form.querySelector('#wholesale-target');
  const all=scope.value==='all';area.hidden=all;target.disabled=all;target.required=!all;if(all)return;
  target.replaceChildren(new Option('Loading…',''));const url=new URL(form.dataset.searchUrl,location.href);if(url.origin!==location.origin)return;
  url.searchParams.set('scope',scope.value);url.searchParams.set('q',search.value);
  try{const res=await fetch(url,{headers:{Accept:'application/json'},signal:controller.signal,cache:'no-store'});if(!res.ok)throw Error();const data=await res.json();if(controller.signal.aborted||!form.isConnected)return;target.replaceChildren(new Option('Select target',''));data.items.forEach(x=>target.add(new Option(x.name,x.id)));}catch(e){if(!controller.signal.aborted&&form.isConnected)target.replaceChildren(new Option('Could not load targets',''));}
 }
 document.addEventListener('change',e=>{const form=e.target.closest('#wholesale-form');if(!form)return;if(e.target.id==='wholesale-scope'){form.querySelector('#wholesale-search').value='';refresh(form);}else if(e.target.id==='wholesale-search')refresh(form);});
})();
