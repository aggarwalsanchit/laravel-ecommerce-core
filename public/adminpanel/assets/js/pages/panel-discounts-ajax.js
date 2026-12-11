(() => {
 'use strict';
 const region=()=>document.querySelector('[data-panel-ajax-region="discounts"]');
 if(!region()||!window.PanelAjax)return;
 const boxes=()=>[...region().querySelectorAll('.discount-checkbox')];
 function selection(){const list=boxes(), count=list.filter(b=>b.checked).length, all=region().querySelector('#selectAllDiscounts');if(all){all.checked=list.length>0&&count===list.length;all.indeterminate=count>0&&count<list.length;all.disabled=!list.length||PanelAjax.isBusy();}const label=region().querySelector('#discountSelectionCount');if(label)label.textContent=count+' selected';region().querySelectorAll('[data-discount-action]').forEach(b=>b.disabled=!count||PanelAjax.isBusy());}
 document.addEventListener('change',e=>{if(!region()?.contains(e.target))return;if(e.target.id==='selectAllDiscounts')boxes().forEach(b=>b.checked=e.target.checked);if(e.target.matches('#selectAllDiscounts,.discount-checkbox'))selection();});
 document.addEventListener('click',e=>{const b=e.target.closest('button');if(!b||!region()?.contains(b))return;if(b.hasAttribute('data-discount-filter')){const form=region().querySelector('#searchForm');form.elements.namedItem(b.dataset.discountFilter).value=b.dataset.value;form.requestSubmit();return;}if(b.dataset.discountAction){const ids=boxes().filter(x=>x.checked).map(x=>Number(x.value));if(!ids.length)return;const action=b.dataset.discountAction;PanelAjax.mutate({url:region().dataset.bulkUrl,payload:{action,ids},button:b,confirm:`${action[0].toUpperCase()+action.slice(1)} ${ids.length} selected discount(s)?`});return;}if(b.dataset.deleteUrl){PanelAjax.mutate({url:b.dataset.deleteUrl,method:'DELETE',button:b,confirm:'Delete this discount? This cannot be undone.'});}});
 document.addEventListener('panel:region-updated',selection);document.addEventListener('panel:mutation-finished',selection);selection();
})();
