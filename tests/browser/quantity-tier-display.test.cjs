const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../../public/storefront-assets/js/storefront-product.js'),'utf8');
const fn=source.slice(source.indexOf(' function refreshQuantityEstimate()'),source.indexOf('\n function showStock()'));
function fixture(n){
 const buttons=[{dataset:{tierMin:1,tierMax:10}},{dataset:{tierMin:11,tierMax:100}}].map(b=>({...b,closest:()=>null,setAttribute(k,v){this[k]=v}}));
 const qty={value:String(n)},summary={};
 const panel={style:{},querySelector:s=>s==='[data-sf-tier-data]'?{textContent:JSON.stringify({0:[{min:1,max:10,price:1499},{min:11,max:100,price:1199}]})}:summary,querySelectorAll:()=>buttons};
 const ctx={qty,key:()=> '0',root:{querySelector:()=>panel},Intl};vm.createContext(ctx);vm.runInContext(fn+'\nrefreshQuantityEstimate()',ctx);return {summary,buttons};
}
test('quantity 11 selects second tier and calculates whole-order subtotal',()=>{const f=fixture(11);assert.equal(f.buttons[0]['aria-pressed'],'false');assert.equal(f.buttons[1]['aria-pressed'],'true');assert.match(f.summary.textContent,/13,189\.00/);});
test('quantity 10 uses first tier',()=>{const f=fixture(10);assert.equal(f.buttons[0]['aria-pressed'],'true');assert.match(f.summary.textContent,/14,990\.00/);});
test('out-of-range quantity clears estimate and selection',()=>{const f=fixture(101);assert.equal(f.summary.textContent,'');assert.ok(f.buttons.every(b=>b['aria-pressed']==='false'));});
