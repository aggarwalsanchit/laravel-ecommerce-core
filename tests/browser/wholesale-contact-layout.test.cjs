const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const read=p=>fs.readFileSync(path.join(__dirname,'../..',p),'utf8');
test('shared product detail renders wholesale after stock and before purchase',()=>{
 const view=read('resources/views/storefront/products/show.blade.php');
 const stock=view.indexOf("@include('storefront.products.progress')");
 const contact=view.indexOf("@include('storefront.products.wholesale-contact')");
 const purchase=view.indexOf("@include('storefront.products.purchase')");
 assert.ok(stock>=0&&stock<contact&&contact<purchase);
 assert.equal(view.match(/@include\('storefront\.products\.wholesale-contact'\)/g).length,1);
 const controller=read('app/Http/Controllers/Frontend/StorefrontCatalogController.php');
 assert.match(controller,/return \$details->show\(\$product,\$legacy,\$layouts,\$sections,\$designs,true\)/);
 const purchaseView=read('resources/views/storefront/products/purchase.blade.php');
 assert.ok(purchaseView.indexOf("@include('storefront.products.volume')")<purchaseView.indexOf('ADD TO CART'));
 assert.match(read('resources/views/storefront/products/volume.blade.php'),/Sample price/);
});
test('variant contact updates and hides when there is no rule',()=>{
 const source=read('public/storefront-assets/js/storefront-product.js');
 const line=source.split('\n').find(l=>l.includes("const contact=root.querySelector('[data-sf-wholesale-contact]')"));
 assert.ok(line);
 const link={},contact={style:{},querySelector:s=>s==='[data-sf-wholesale-data]'?{textContent:'{"12":"+919876543210"}'}:link};
 let selected='12';const context={root:{querySelector:()=>contact},key:()=>selected};
 vm.createContext(context);vm.runInContext('{'+line+'}',context);
 assert.equal(contact.hidden,false);assert.equal(link.href,'tel:+919876543210');
 selected='13';vm.runInContext('{'+line+'}',context);assert.equal(contact.hidden,true);assert.equal(link.textContent,'');assert.equal(link.href,'#');
});
