// Dependency-free isolated state tests; not a real browser integration test.
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname, '../../public/adminpanel/assets/js/panel-loader.js'), 'utf8');
function setup() {
    let timerId = 0;
    const timers = new Map(), listeners = {}, documentListeners = {};
    let fontReady;
    const ready = new Promise(resolve => {fontReady = resolve;});
    const parts={'.panel-loader-bar':{style:{}},'.panel-loader-percent':{textContent:''},'.panel-loader-box':{hidden:true}};
    const el = {hidden: true,querySelector:k=>parts[k]};
    class Element {constructor(url,attrs={}){this.href=url;this.target=attrs.target||'';this.attrs=attrs;} closest(q){return q==='a[href]'?this:this.attrs.off?this:null;} hasAttribute(k){return !!this.attrs[k];} getAttribute(k){return k==='href'?this.href:this.attrs[k]??null;}}
    class HTMLFormElement extends Element {}
    const location = new URL('https://example.test/admin/products');
    const window = {addEventListener:(k,v)=>listeners[k]=v,fetch:()=>Promise.resolve({ok:true})};
    const document = {getElementById:()=>el,readyState:'loading',baseURI:location.href,fonts:{load:()=>ready,ready},addEventListener:(k,v)=>documentListeners[k]=v};
    vm.runInNewContext(source,{window,document,location,Element,HTMLFormElement,URL,Headers,Request,Promise,Map,WeakMap,Symbol,setTimeout:(f,d)=>{const id=++timerId;timers.set(id,{f,d});return id;},clearTimeout:id=>timers.delete(id),setInterval:()=>0,clearInterval:()=>{}});
    const flush = delay => {for(const [id,t] of [...timers])if(t.d===delay){timers.delete(id);t.f();}};
    const loaded = async()=>{documentListeners.DOMContentLoaded();fontReady();await new Promise(setImmediate);flush(220);};
    const click=(url,attrs={},prevented=false)=>listeners.click({button:0,target:new Element(url,attrs),defaultPrevented:prevented});
    return {el,window,listeners,loaded,flush,click,Element,HTMLFormElement};
}
test('initial overlay waits for icon font readiness',async()=>{const s=setup();assert.equal(s.el.hidden,false);await s.loaded();assert.equal(s.el.hidden,true);});
test('navigation opens overlay immediately and bfcache clears it',async()=>{const s=setup();await s.loaded();s.click('https://example.test/admin/orders');assert.equal(s.el.hidden,false);s.listeners.pageshow({persisted:true});s.flush(220);assert.equal(s.el.hidden,true);});
test('prevented, download and external navigation remain quiet',async()=>{const s=setup();await s.loaded();s.click('https://example.test/admin/orders',{},true);s.click('https://example.test/admin/orders/export');s.click('https://outside.test/');s.click('https://example.test/admin/orders',{off:true});assert.equal(s.el.hidden,true);});
test('concurrent operations clear only after final completion',async()=>{const s=setup();await s.loaded();const a=s.window.PanelLoader.begin(),b=s.window.PanelLoader.begin();s.flush(120);assert.equal(s.el.hidden,false);a();assert.equal(s.el.hidden,false);b();s.flush(220);assert.equal(s.el.hidden,true);});
test('initial and navigation timeouts recover',async()=>{const s=setup();s.flush(12000);s.flush(220);assert.equal(s.el.hidden,true);s.window.PanelLoader.navigation();assert.equal(s.el.hidden,false);s.flush(30000);s.flush(220);assert.equal(s.el.hidden,true);});
test('opted-out background fetch does not open loader',async()=>{const s=setup();await s.loaded();await s.window.fetch('https://example.test/admin/notifications/feed',{headers:{'X-Panel-Loader':'off'}});s.flush(120);assert.equal(s.el.hidden,true);});
