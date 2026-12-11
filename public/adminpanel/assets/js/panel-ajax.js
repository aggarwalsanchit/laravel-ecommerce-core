/* Opt-in management AJAX only. Existing authorization, CSRF and validation remain server-side. */
(() => {
 'use strict';
 const selector='[data-panel-ajax-region]';
 const main=document.getElementById('panel-main');
 if(!main)return;
 const notify=(type,text)=>window.PanelNotify?.show(type,text);
 const csrf=()=>document.querySelector('meta[name="csrf-token"]')?.content||'';
 let pending=null, mutationBusy=false, generation=0, searchTimer, historyDuringMutation=false;
 const region=()=>main.querySelector(selector);
 function local(raw){const url=new URL(raw,location.href);if(url.origin!==location.origin||!/^https?:$/.test(url.protocol))throw Error('Invalid request address.');return url;}
 function sameList(raw){return local(raw).pathname===location.pathname;}
 function failure(status,data){if(status===401||status===419)return 'Your session has expired. Refresh and sign in again.';if(status===403)return 'You do not have permission to perform this action.';if(status===422)return Object.values(data?.errors||{}).flat().map(String).join('\n')||data?.message||'Check the submitted information.';if(status===429)return 'Too many requests. Try again shortly.';if(status>=500)return 'The server could not complete the request. Check the current data before retrying.';return typeof data?.message==='string'?data.message:'The request could not be completed.';}
 async function jsonRequest(raw,method,payload){
  const url=local(raw), headers={'Accept':'application/json','X-CSRF-TOKEN':csrf(),'X-Requested-With':'XMLHttpRequest'};
  if(payload&&!(payload instanceof FormData)){headers['Content-Type']='application/json';payload=JSON.stringify(payload);}
  const response=await fetch(url,{method,headers,body:payload,credentials:'same-origin',redirect:'error',cache:'no-store'});
  let data=null;if(response.headers.get('content-type')?.includes('json')){try{data=await response.json();}catch{}}
  if(!response.ok)throw Object.assign(new Error(failure(response.status,data)),{validation:data?.errors});
  if(data?.success!==true)throw new Error('The server did not confirm success. Check the current data before retrying.');
  return data;
 }
 function setBusy(node,on){if(node){node.classList.toggle('panel-ajax-busy',on);if(on)node.setAttribute('aria-busy','true');else node.removeAttribute('aria-busy');}}
 async function refresh(raw=location.href,{historyMode='none',focusName=null,allowMutation=false}={}){
  const current=region();if(!current||(!allowMutation&&mutationBusy))return false;
  const url=local(raw);if(!sameList(url))throw Error('Cannot load a different management page into this list.');
  pending?.abort();const controller=new AbortController();pending=controller;const version=++generation;setBusy(current,true);
  try{
   const response=await fetch(url,{headers:{Accept:'text/html','X-Panel-Loader':'off'},credentials:'same-origin',cache:'no-store',signal:controller.signal});
   if(!response.ok)throw Error(failure(response.status));
   if(!sameList(response.url)||!response.headers.get('content-type')?.includes('text/html'))throw Error('The requested list is unavailable. Refresh and sign in again if necessary.');
   const doc=new DOMParser().parseFromString(await response.text(),'text/html');
   const replacement=[...doc.querySelectorAll(selector)].find(n=>n.dataset.panelAjaxRegion===current.dataset.panelAjaxRegion);
   if(!replacement)throw Error('The server did not return the expected list. Refresh to recover.');
   if(version!==generation||controller.signal.aborted)return false;
   // No script execution, no dynamic event handler injection: only explicitly opted-in server-rendered regions.
   replacement.querySelectorAll('script').forEach(n=>n.remove());
   const activeTab=current.querySelector('[data-bs-toggle=tab].active')?.getAttribute('data-bs-target');
   const fresh=document.importNode(replacement,true);current.replaceWith(fresh);
   if(allowMutation&&activeTab&&window.bootstrap?.Tab){const tab=[...fresh.querySelectorAll('[data-bs-toggle=tab]')].find(n=>n.getAttribute('data-bs-target')===activeTab);if(tab)bootstrap.Tab.getOrCreateInstance(tab).show();}
   if(historyMode==='push'&&url.href!==location.href)history.pushState({panelAjax:true},'',url);
   if(historyMode==='replace')history.replaceState({panelAjax:true},'',url);
   if(focusName){const input=[...fresh.querySelectorAll('input[name]')].find(n=>n.name===focusName&&n.type!=='hidden');if(input){input.focus({preventScroll:true});try{input.setSelectionRange(input.value.length,input.value.length);}catch{}}}
   document.dispatchEvent(new CustomEvent('panel:region-updated',{detail:{region:fresh}}));
   return true;
  }finally{if(pending===controller){pending=null;setBusy(current,false);}}
 }
 function getUrl(form){const url=local(form.action||location.href);url.search='';for(const [k,v] of new FormData(form)){if(typeof v==='string'&&v!=='')url.searchParams.append(k,v);}return url;}
 function load(raw,options){refresh(raw,options).catch(e=>{if(e.name!=='AbortError')notify('error',e.message);});}
 async function confirmAction(message){if(!message)return true;if(window.Swal){return (await Swal.fire({title:message,icon:'warning',showCancelButton:true,confirmButtonText:'Confirm'})).isConfirmed;}return window.confirm(message);}
 function clearErrors(form){form.querySelectorAll('[data-panel-error]').forEach(n=>n.remove());form.querySelectorAll('[data-panel-invalid]').forEach(n=>{n.classList.remove('is-invalid');n.removeAttribute('data-panel-invalid');});}
 function showErrors(form,errors){if(!form||!errors)return;for(const [key,values] of Object.entries(errors)){const name=key.replace(/\.([^\.]+)/g,'[$1]');const field=[...form.elements].find(el=>el.name===name||el.name===key);if(!field||field.type==='hidden')continue;field.classList.add('is-invalid');field.dataset.panelInvalid='1';const error=document.createElement('div');error.className='invalid-feedback d-block';error.dataset.panelError='1';error.textContent=[].concat(values).join(' ');field.after(error);}}
 async function mutate({url,method='POST',payload,button,form,confirm,refreshList=true}){
  if(mutationBusy)return false;
  mutationBusy=true;clearTimeout(searchTimer);pending?.abort();++generation;
  const node=region();const originallyDisabled=button?.disabled;let confirmedSuccess=false;
  if(button){button.disabled=true;button.classList.add('panel-action-busy');button.setAttribute('aria-busy','true');}
  if(form)clearErrors(form);
  try{
   if(!await confirmAction(confirm))return false;
   setBusy(node,true);
   const data=await jsonRequest(url,method,payload);confirmedSuccess=true;
   if(data.redirect){const destination=local(data.redirect);try{sessionStorage.setItem('panel-refresh-notice',JSON.stringify({kind:'success',message:data.message||'Changes saved.'}));}catch{} location.assign(destination.href);return true;}
   if(window.bootstrap?.Modal){
    for(const modal of [...(node?.querySelectorAll('.modal.show')||[])]){
     const instance=bootstrap.Modal.getInstance(modal);if(instance) await new Promise(resolve=>{modal.addEventListener('hidden.bs.modal',resolve,{once:true});instance.hide();setTimeout(resolve,600);});
    }
   }
   if(refreshList&&node){try{if(!await refresh(location.href,{allowMutation:true}))throw Error('Refresh interrupted');}catch{try{sessionStorage.setItem('panel-refresh-notice',JSON.stringify({kind:'success',message:data.message||'Changes saved.'}));}catch{} location.reload();return true;}}
   notify('success',data.message||'Changes saved.');return true;
  }catch(e){if(form)showErrors(form,e.validation);notify('error',e.message||'Request failed. Check the current data before retrying.');return false;}
  finally{mutationBusy=false;setBusy(node,false);if(button?.isConnected){button.disabled=!!originallyDisabled;button.classList.remove('panel-action-busy');button.removeAttribute('aria-busy');}document.dispatchEvent(new Event('panel:mutation-finished'));if(historyDuringMutation){historyDuringMutation=false;load(location.href);}}
 }
 window.PanelAjax=Object.freeze({refresh,mutate,notify,confirm:confirmAction,isBusy:()=>mutationBusy});
 document.addEventListener('submit',e=>{const form=e.target;if(!(form instanceof HTMLFormElement)||e.defaultPrevented)return;const current=form.closest(selector);if(form.hasAttribute('data-panel-ajax-mutation')){if(e.submitter?.hasAttribute('formtarget')||e.submitter?.hasAttribute('formaction'))return;e.preventDefault();const payload=new FormData(form,e.submitter||undefined);mutate({url:form.action,method:form.method.toUpperCase(),payload,button:e.submitter,form,confirm:form.dataset.panelConfirm,refreshList:!!current});return;}if(!current||form.method.toLowerCase()!=='get'||!sameList(form.action))return;e.preventDefault();clearTimeout(searchTimer);load(getUrl(form),{historyMode:'push'});});
 document.addEventListener('click',e=>{if(e.defaultPrevented||e.button!==0||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;const a=e.target.closest('a[href]');if(!a||!a.closest(selector)||a.hasAttribute('download')||a.target&&a.target!=='_self'||a.hasAttribute('data-bs-toggle'))return;if(!a.matches('.pagination a,.dropdown-menu a,.btn-light,.btn-outline-secondary')||!sameList(a.href))return;e.preventDefault();clearTimeout(searchTimer);load(a.href,{historyMode:'push'});});
 document.addEventListener('input',e=>{const input=e.target;if(!input.matches(`${selector} input[name="q"],${selector} input[name="search"]`)||!input.form||input.form.method.toLowerCase()!=='get')return;clearTimeout(searchTimer);if(mutationBusy)return;pending?.abort();++generation;searchTimer=setTimeout(()=>load(getUrl(input.form),{historyMode:'replace',focusName:document.activeElement===input?input.name:null}),400);});
 document.addEventListener('change',e=>{const select=e.target;if(select.matches(`${selector} form[method="GET"] select`))select.form.requestSubmit();});
 window.addEventListener('popstate',()=>{if(!region())return;clearTimeout(searchTimer);if(mutationBusy){historyDuringMutation=true;return;}load(location.href);});
})();
