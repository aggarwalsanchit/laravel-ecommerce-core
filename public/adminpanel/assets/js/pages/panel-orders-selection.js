(() => {
 'use strict';
 const region=()=>document.querySelector('[data-panel-ajax-region="orders"]');if(!region())return;
 const boxes=()=>[...region().querySelectorAll('.order-select')];
 function update(){const list=boxes(), count=list.filter(x=>x.checked).length;const all=region().querySelector('#select-all-orders'), counter=region().querySelector('#selected-order-count'), download=region().querySelector('#download-selected-orders');if(counter)counter.textContent=count;if(download)download.disabled=!count;if(all){all.checked=!!list.length&&count===list.length;all.indeterminate=count>0&&count<list.length;all.disabled=!list.length;}}
 document.addEventListener('change',e=>{if(!region()?.contains(e.target))return;if(e.target.id==='select-all-orders')boxes().forEach(b=>b.checked=e.target.checked);if(e.target.matches('#select-all-orders,.order-select'))update();});
 document.addEventListener('click',e=>{if(!e.target.closest('#download-selected-orders'))return;const references=boxes().filter(x=>x.checked).map(x=>x.value);if(!references.length)return;const url=URL.createObjectURL(new Blob([references.join('\n')+'\n'],{type:'text/plain;charset=utf-8'}));const a=document.createElement('a');a.href=url;a.download='selected-order-references.txt';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);});
 document.addEventListener('panel:region-updated',update);update();
})();
