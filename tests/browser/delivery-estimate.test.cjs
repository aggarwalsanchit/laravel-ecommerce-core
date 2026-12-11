const {test}=require('node:test');
const assert=require('node:assert/strict');
const vm=require('node:vm');
const fs=require('node:fs');
const path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../../public/storefront-assets/js/storefront-delivery-estimate.js'),'utf8');
function fixture(value,fetch){const handlers={};const input={value,matches:()=>true};const button={disabled:false};const result={textContent:''};const box={dataset:{url:'/storefront/delivery-estimate'},querySelector:s=>s==='input'?input:s==='[data-sf-pin-submit]'?button:result,closest:()=>box};input.closest=()=>box;vm.runInNewContext(source,{document:{addEventListener:(type,fn)=>handlers[type]=fn},location:{href:'https://example.test/product'},URL,fetch});return {input,button,result,submit:()=>handlers.submit({target:box,preventDefault(){}}),edit:()=>handlers.input({target:input})};}
test('invalid PIN does not request network',async()=>{const f=fixture('012345',()=>assert.fail('unexpected fetch'));await f.submit();assert.match(f.result.textContent,/valid/);});
test('valid PIN sends encoded request and renders message',async()=>{const f=fixture('141001',async url=>{assert.equal(url.searchParams.get('pin'),'141001');return {ok:true,json:async()=>({message:'2–5 calendar days'})};});await f.submit();assert.equal(f.result.textContent,'2–5 calendar days');assert.equal(f.button.disabled,false);});
test('network error releases button',async()=>{const f=fixture('141001',async()=>{throw Error('offline')});await f.submit();assert.match(f.result.textContent,/unavailable/);assert.equal(f.button.disabled,false);});
test('editing PIN clears stale result',async()=>{let finish;const f=fixture('141001',()=>new Promise(r=>finish=r));const pending=f.submit();f.input.value='141002';f.edit();finish({ok:true,json:async()=>({message:'old result'})});await pending;assert.equal(f.result.textContent,'');});
test('duplicate submit while checking is ignored',async()=>{let finish,calls=0;const f=fixture('141001',()=>{calls++;return new Promise(r=>finish=r)});const pending=f.submit();await f.submit();assert.equal(calls,1);finish({ok:true,json:async()=>({message:'ok'})});await pending;});

test('saved PIN form automatically submits once',()=>{let calls=0;const form={dataset:{autoPin:'1'},requestSubmit(){calls++}};const doc={readyState:'complete',addEventListener(){},querySelectorAll(){return form.dataset.autoPin?[form]:[]}};const ctx={document:doc};vm.runInNewContext(source,ctx);ctx.initializeDeliveryPins();assert.equal(calls,1);});
