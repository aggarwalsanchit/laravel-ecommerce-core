/* Phase 1: shared catalog and account management actions. */
(() => {
 'use strict';
 let busy=false, pending=null, navigating=false;
 function recover(url, message){
  if(navigating)return; navigating=true;
  if(message)try{sessionStorage.setItem("panel-refresh-notice",JSON.stringify({kind:"success",message}));}catch{}
  location.replace(url.href);
 }
 const notice=(kind,msg)=>window.PanelNotify?.show(kind,msg);
 async function submit(form){
  if(busy||navigating||!form)return false;
  busy=true;
  try {
   const url=new URL(form.action,location.href);if(url.origin!==location.origin)throw Error('Invalid action URL.');
   const response=await fetch(url,{method:'POST',body:new FormData(form),credentials:'same-origin',redirect:'error',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
   const data=await response.json();
   if(!response.ok||data.success!==true)throw Error(data.message||'Unable to complete action.');
   const message=data.message||'Changes saved.';
   if(await refresh(location.href,data.errors?.length?null:message))notice(data.errors?.length?'warning':'success',message);
   else if(!navigating)recover(new URL(location.href),data.errors?.length?null:message);
   return true;
  }catch(e){notice('error',e.message||'Unable to confirm the action. Check the current data before retrying.');return false;}
  finally{busy=false;}
 }
 // For legacy list handlers, update only the rendered table, pagination and statistics.
 async function refresh(raw=location.href,message=null){
  if(navigating)return false;
  const url=new URL(raw,location.href);if(url.origin!==location.origin||url.pathname!==location.pathname)return false;
  const page=document.getElementById('panel-main');if(!page){recover(url,message);return false;}
  pending?.abort(); const controller=new AbortController();pending=controller;
  page.setAttribute('aria-busy','true');
  try{
   const res=await fetch(url,{credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html','X-Panel-Loader':'off'},signal:controller.signal});
   if(!res.ok||new URL(res.url).pathname!==url.pathname)throw Error('List unavailable.');
   const doc=new DOMParser().parseFromString(await res.text(),'text/html');
   const next=doc.getElementById('panel-main');if(!next)throw Error('List unavailable.');
   // Preserve page-level event bindings; replace only tables and pagination. Existing delegated listeners keep working.
   const containers=[...page.querySelectorAll('[id$="TableContainer"],#phase1UsersTable')];
   if(!containers.length)throw Error('No supported table region.');
   for(const c of containers){const n=next.querySelector('#'+CSS.escape(c.id));if(!n)throw Error('Table unavailable.');}
   if(controller.signal.aborted)return false;
   for(const c of containers){const n=next.querySelector('#'+CSS.escape(c.id));c.replaceChildren(...Array.from(n.childNodes).map(x=>document.importNode(x,true)));}
   const a=page.querySelector('#paginationContainer'), b=next.querySelector('#paginationContainer');if(a&&b)a.replaceChildren(...Array.from(b.childNodes).map(x=>document.importNode(x,true)));
   const stats=page.querySelectorAll('[data-phase1-stat]');stats.forEach(el=>{const n=next.querySelector('[data-phase1-stat="'+CSS.escape(el.dataset.phase1Stat)+'"]');if(n)el.textContent=n.textContent;});
   page.querySelectorAll('input[type=checkbox]').forEach(c=>{if(c.id==='selectAll'||c.closest('tbody'))c.checked=false;});
   page.querySelector('#selectAll')?.dispatchEvent(new Event('change',{bubbles:true}));
   if(window.jQuery&&jQuery.fn.tooltip)jQuery(page).find('[data-bs-toggle="tooltip"]').tooltip();
   document.dispatchEvent(new CustomEvent('panel:region-updated',{detail:{region:page}}));
   if(url.href!==location.href)history.pushState({panelPhase1:true},'',url);
   return true;
  }catch(e){if(e.name!=='AbortError' && pending===controller)recover(url,message);return false;}
  finally{if(pending===controller){pending=null;page.removeAttribute('aria-busy');}}
 }
 window.addEventListener('popstate',()=>{if(document.querySelector('#phase1UsersTable')) location.reload();});
 function reload(){return refresh();}
 window.PanelPhase1=Object.freeze({submit,refresh,reload});
})();
