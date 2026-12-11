(() => {
 'use strict';
 const input=document.getElementById('shop_postal_code'), country=document.getElementById('country_id'), state=document.getElementById('state_id'), city=document.querySelector('[name="shop_city"]'), status=document.getElementById('postal-check-status'), retry=document.getElementById('postal-check-retry');
 if(!input||!country||!state||!city||!status||!retry)return;
 let timer, controller, serial=0, cached=null;
 const india=()=>country.selectedOptions[0]?.dataset.iso2?.toUpperCase()==='IN';
 const normalize=s=>{const v=String(s||'').toLowerCase().replace(/[^a-z0-9]/g,'');return ({orissa:'odisha',uttaranchal:'uttarakhand',pondicherry:'puducherry',nctofdelhi:'delhi',newdelhi:'delhi'})[v]||v;};
 function render(kind,message){status.dataset.kind=kind;status.textContent=message;input.classList.toggle('postal-verified',kind==='valid');input.classList.toggle('postal-invalid',kind==='invalid');retry.hidden=kind!=='unavailable';}
 function compare(data){
  if(data.status==='invalid'){render('invalid','PIN code not found. Please check the number.');return;}
  if(data.status!=='valid'||!Array.isArray(data.states)||!Array.isArray(data.districts)){render('unavailable','Live verification unavailable. You can retry or save for manual review.');return;}
  const region=data.districts.join(', ')+' · '+data.states.join(', ');
  const chosen=state.value?normalize(state.selectedOptions[0]?.textContent):'';
  if(chosen&&!data.states.some(s=>normalize(s)===chosen)){render('invalid','PIN code belongs to '+region+'. Please correct the state.');return;}
  const town=normalize(city.value);
  if(town&&![...data.districts,...(data.offices||[])].some(v=>normalize(v)===town)){render('warning','PIN found: '+region+'. Please confirm your city/locality.');return;}
  render('valid',(data.source==='postal_snapshot'?'✓ PIN found in postal directory snapshot — ':data.source==='local_directory'?'✓ PIN verified against local postal directory — ':'✓ PIN code verified — ')+region);
 }
 async function check(force=false){
  clearTimeout(timer);controller?.abort();const version=++serial;
  const pin=input.value.trim();input.inputMode=india()?'numeric':'text';
  if(!india()){render('','');return;}
  if(!pin){render('','Enter your six-digit PIN code.');return;}
  if(!/^[1-9][0-9]{5}$/.test(pin)){render('invalid','Enter a six-digit Indian PIN code.');return;}
  if(!force&&cached?.pin===pin){compare(cached.data);return;}
  render('loading','Checking PIN code…');controller=new AbortController();
  try{const r=await fetch(input.dataset.lookupUrl.replace(/123456$/,pin),{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!r.ok)throw Error('lookup');const data=await r.json();if(version!==serial)return;if(data.status==='valid'||data.status==='invalid')cached={pin,data};compare(data);}catch(e){if(version===serial&&e.name!=='AbortError')render('unavailable','Live verification unavailable. You can retry or save for manual review.');}
 }
 function schedule(){clearTimeout(timer);controller?.abort();++serial;render('','');timer=setTimeout(check,400);}
 input.addEventListener('input',schedule);country.addEventListener('change',schedule);state.addEventListener('change',schedule);city.addEventListener('input',schedule);retry.addEventListener('click',()=>check(true));check();
})();
