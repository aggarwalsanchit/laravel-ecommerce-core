(() => {
 'use strict';
 function notify(kind, message) {
  const type=['success','error','warning','info'].includes(kind)?kind:'info';
  const text=String(message||'');
  if(!text)return;
  if(window.Swal){
   const options={icon:type,title:type[0].toUpperCase()+type.slice(1),text,toast:true,position:'top-end',showConfirmButton:false,showCloseButton:true};
   if(type==='success'||type==='info'){options.timer=4000;options.timerProgressBar=true;}
   return Swal.fire(options);
  }
  const host=document.querySelector('#panel-notice-host')||Object.assign(document.createElement('div'),{id:'panel-notice-host'});
  if(!host.isConnected)document.body.append(host);
  const item=document.createElement('div');item.className='panel-ajax-notice panel-notice-'+type;item.setAttribute('role',type==='error'?'alert':'status');
  const copy=document.createElement('span');copy.textContent=text;const close=document.createElement('button');close.type='button';close.textContent='×';close.setAttribute('aria-label','Dismiss notification');close.addEventListener('click',()=>item.remove());item.append(copy,close);host.append(item);
  if(type==='success'||type==='info')setTimeout(()=>item.remove(),4000);
 }
 window.PanelNotify=Object.freeze({show:notify});
 try{const raw=sessionStorage.getItem('panel-refresh-notice');if(raw){sessionStorage.removeItem('panel-refresh-notice');const data=JSON.parse(raw);notify(data.kind,data.message);}}catch{}
 const flashes=document.querySelector('[data-panel-flashes]');
 if(flashes){try{const messages=JSON.parse(flashes.dataset.panelFlashes);(async()=>{for(const m of messages)await notify(m.icon,m.text);})();}catch{}}
})();
