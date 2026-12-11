// Isolated AJAX protocol tests: no database, network, or authenticated Laravel session.
const test=require('node:test'), assert=require('node:assert/strict'), vm=require('node:vm'), fs=require('node:fs'), path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../../public/adminpanel/assets/js/panel-ajax.js'),'utf8');
function setup(mode){
 const calls=[], messages=[], notices=[], events=[]; let reloads=0, fresh=null;
 const location=new URL('https://example.test/admin/orders?status=confirmed&page=2'); location.reload=()=>reloads++;
 const node=()=>({dataset:{panelAjaxRegion:'orders'},classList:{toggle(){}},setAttribute(){},removeAttribute(){},querySelector(){return null},querySelectorAll(){return []},replaceWith(n){fresh=n;}});
 const old=node(),next=node(); const main={querySelector(){return fresh||old;}};
 const document={getElementById:()=>main,querySelector:()=>({content:'csrf'}),addEventListener(){},importNode:n=>n,dispatchEvent:e=>events.push(e.type)};
 const window={PanelNotify:{show:(kind,msg)=>messages.push([kind,msg])},addEventListener(){}};
 const response=(status,data,type)=>({ok:status>=200&&status<300,status,url:location.href,headers:{get:()=>type},json:async()=>data,text:async()=>'<html></html>'});
 const fetch=async(url,opts)=>{calls.push([String(url),opts]);if(opts.method==='POST')return mode==='validation'?response(422,{errors:{name:['Required']}},'application/json'):response(200,{success:true,message:'Saved'},'application/json');return mode==='refresh-fail'?response(500,{},'text/html'):response(200,{},'text/html');};
 const ctx={window,document,location,fetch,URL,FormData,AbortController,Error,clearTimeout,setTimeout,DOMParser:class{parseFromString(){return {querySelectorAll:()=>[next]};}},CustomEvent:class{constructor(type){this.type=type;}},Event:class{constructor(type){this.type=type;}},sessionStorage:{setItem:(key,value)=>notices.push(JSON.parse(value))}};
 vm.runInNewContext(source,ctx); return {api:window.PanelAjax,calls,messages,notices,events,location,updated:()=>fresh===next,reloads:()=>reloads};
}
test('successful update fetches uncached current filtered list before success message',async()=>{const s=setup('ok');assert.equal(await s.api.mutate({url:'/admin/orders/1',payload:{status:'shipped'}}),true);assert.equal(s.calls.length,2);assert.equal(s.calls[1][0],s.location.href);assert.equal(s.calls[1][1].cache,'no-store');assert.equal(s.updated(),true);assert.deepEqual(s.messages,[['success','Saved']]);assert.equal(s.reloads(),0);});
test('failed post-mutation refresh reloads automatically and carries success notice',async()=>{const s=setup('refresh-fail');assert.equal(await s.api.mutate({url:'/admin/orders/1'}),true);assert.equal(s.reloads(),1);assert.equal(s.notices[0].message,'Saved');assert.equal(s.updated(),false);});
test('validation failure does not display success or refresh',async()=>{const s=setup('validation');assert.equal(await s.api.mutate({url:'/admin/orders/1'}),false);assert.equal(s.calls.length,1);assert.deepEqual(s.messages,[['error','Required']]);assert.equal(s.reloads(),0);});
