const editorConfig=JSON.parse(document.querySelector('[data-product-editor-config]').dataset.productEditorConfig);
$(document).ready(function() {
        const productEscapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
        document.getElementById('productForm').addEventListener('invalid', function(event) {
            const pane = event.target.closest('.tab-pane');
            if (pane && window.bootstrap) { const tab = document.querySelector('[data-bs-target="#'+pane.id+'"]'); if(tab) bootstrap.Tab.getOrCreateInstance(tab).show(); }
        }, true);
            // Initialize Select2
            $('.select2-single').select2({
                theme: 'default',
                width: '100%',
                placeholder: 'Select option',
            });

            let choicesInstances = [];
            let selectedCategoriesByLevel = {
                0: []
            };

            const tagsSelect = document.getElementById('tags_select');
            if (tagsSelect) {
                const tagsChoices = new Choices(tagsSelect, {
                    removeItemButton: true,
                    removeItems: true,
                    duplicateItemsAllowed: false,
                    placeholder: true,
                    placeholderValue: 'Select tags',
                    searchEnabled: true,
                    searchChoices: true,
                    searchResultLimit: 20,
                    shouldSort: true,
                    itemSelectText: '',
                    addItems: true,
                    addItemFilter: null,
                    removeItemButton: true,
                });
            }
            let variantCounter = 0;
            
const inlineVendor=editorConfig.inlineVendor,inlineRoutes=editorConfig.inlineRoutes;
const inlineCategories=new Map(editorConfig.inlineCategories.map(c=>[String(c.id),c]));
const inlineColors=editorConfig.colors,inlineSizes=editorConfig.sizes;
const inlinePending=[];
const inlineLookup=editorConfig.inlineLookup;
const inlineCsrf=document.querySelector('#productForm input[name="_token"]').value;
const inlineStatus=document.createElement('div');inlineStatus.className='alert alert-info mt-2';inlineStatus.hidden=true;inlineStatus.setAttribute('role','status');document.querySelector('#productTabs').after(inlineStatus);
function inlineMessage(text){inlineStatus.textContent=text;inlineStatus.hidden=false;}
function inlineOption(select,item,selected=false){if(!select)return;const id=String(item.id);if(!Array.from(select.options).some(o=>o.value===id))select.add(new Option(item.name,id));if(selected)select.value=id;}
function inlineApply(kind,item,context){
 if(kind==='size'||kind==='color'){const list=kind==='size'?inlineSizes:inlineColors;if(!list.some(x=>String(x.id)===String(item.id)))list.push(item);document.querySelectorAll(`#productForm select[name$="[${kind}_id]"]`).forEach(s=>inlineOption(s,item));return;}
 if(kind==='category'){inlineCategories.set(String(item.id),item);if(!item.parent_id){const s=document.getElementById('primary_category_id');inlineOption(s,item,!s.value);if(s.value===String(item.id))$(s).trigger('change');else $(s).trigger('change.select2');}else{const level=Object.keys(selectedCategoriesByLevel).find(l=>(selectedCategoriesByLevel[l]||[]).map(String).includes(String(item.parent_id)));if(level!==undefined){const next=Number(level)+1;if(choicesInstances[next])choicesInstances[next].setChoices([{value:String(item.id),label:item.name}],'value','label',false);else loadSubcategories(selectedCategoriesByLevel[level],next);}}return;}
 if(kind==='brand'){if(String($('#primary_category_id').val())===String(context.primary)){const s=document.getElementById('brand_id');inlineOption(s,item,true);$(s).trigger('change');}return;}
 if(kind==='attribute'){loadAttributesForSelectedCategories();return;}
 if(kind==='attribute_value'){const block=document.querySelector(`#attributes-container .mb-3[data-attr-id="${Number(context.attribute_id)}"]`);if(!block)return;const sel=block.querySelector('select');if(sel){if(!Array.from(sel.options).some(o=>o.value===item.value))sel.add(new Option(item.label||item.value,item.value));return;}loadAttributesForSelectedCategories();}
}
const inlineModal=document.createElement('div');inlineModal.className='modal fade';inlineModal.tabIndex=-1;inlineModal.setAttribute('aria-label','Add catalog item');inlineModal.innerHTML='<div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><form><div class="modal-body"><div class="alert alert-danger" role="alert" hidden></div><div data-inline-fields></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"></button></div></form></div></div>';document.body.append(inlineModal);
let inlineContext=null;
function inlineField(name,label,options=null,type='text',required=true){const box=document.createElement('div');box.className='mb-3';const lab=document.createElement('label');lab.className='form-label';lab.textContent=label;const el=document.createElement(options?'select':'input');el.className=options?'form-select':'form-control';el.name=name;el.id='inline-'+name;lab.htmlFor=el.id;el.required=required;if(options)options.forEach(([v,t])=>el.add(new Option(t,v)));else{el.type=type;el.maxLength=255;}box.append(lab,el);inlineModal.querySelector('[data-inline-fields]').append(box);return el;}
function inlineOpen(kind,attributeId=null){if(!inlineRoutes[kind])return;const primary=$('#primary_category_id').val();if(['brand','attribute','size'].includes(kind)&&!primary){inlineMessage('Select a primary category first.');return;}inlineContext={kind,primary,attribute_id:attributeId};inlineModal.querySelector('.modal-title').textContent=(inlineVendor?'Request ':'Add ')+kind.replace('_',' ');inlineModal.querySelector('[type=submit]').textContent=inlineVendor?'Submit request':'Add';inlineModal.querySelector('[data-inline-fields]').replaceChildren();inlineModal.querySelector('.alert').hidden=true;
 inlineField(kind==='attribute_value'?'value':'name',kind==='attribute_value'?'Value':'Name');
 if(kind==='category'){const parents=[['','New top-level category']];Object.values(selectedCategoriesByLevel).flat().map(String).forEach(id=>{const c=inlineCategories.get(id);if(c)parents.push([id,c.name]);else parents.push([id,'Selected category #'+id]);});const parent=inlineField('parent_id','Parent category',parents,'text',false);if(primary)parent.value=String(primary);}
 if(kind==='size'){inlineField('code','Size code').maxLength=20;inlineField('gender','Gender',[['Unisex','Unisex'],['Men','Men'],['Women','Women'],['Kids','Kids']]);}
 if(kind==='color')inlineField('code','Color','' || null,'color');
 if(kind==='attribute')inlineField('type','Type',[['text','Text'],['number','Number'],['select','Dropdown'],['multiselect','Multiple choice'],['radio','Radio'],['checkbox','Checkbox']]);
 if(kind==='attribute_value')inlineField('label','Display label',null,'text',false);
 if(inlineVendor){const reason=inlineField('reason','Reason for request');reason.value='Required for this product listing';}
 bootstrap.Modal.getOrCreateInstance(inlineModal).show();
}
inlineModal.querySelector('form').addEventListener('submit',async e=>{e.preventDefault();const ctx=inlineContext;if(!ctx)return;const form=e.currentTarget,btn=form.querySelector('[type=submit]'),err=form.querySelector('.alert');btn.disabled=true;err.hidden=true;const d=Object.fromEntries(new FormData(form));if(d.parent_id==='')d.parent_id=null;if(['size','attribute'].includes(ctx.kind))d.category_ids=[Number(ctx.primary)];if(ctx.kind==='brand')d.categories=[Number(ctx.primary)];if(ctx.kind==='attribute_value')d.attribute_id=ctx.attribute_id;if(!inlineVendor)d.status=true;let url=inlineRoutes[ctx.kind];if(ctx.kind==='attribute_value'&&!inlineVendor)url=url.replace('999999999',String(ctx.attribute_id));try{const res=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':inlineCsrf},body:JSON.stringify(d)});const data=await res.json();if(!res.ok||!data.success)throw Error(Object.values(data.errors||{}).flat().join(' ')||data.message||'Unable to save catalog item.');if(inlineVendor){inlinePending.push({ctx,data:d});inlineMessage('Request submitted. Use Check approved requests on this form after admin approval. Pending items cannot be selected.');}else{inlineApply(ctx.kind,data[ctx.kind==='attribute_value'?'value':ctx.kind],ctx);inlineMessage('New item added. Your product form has been preserved.');}bootstrap.Modal.getInstance(inlineModal).hide();}catch(ex){err.textContent=ex.message;err.hidden=false;}finally{btn.disabled=false;}});
function inlineButton(parent,kind,label,attr=null){if(!parent||!inlineRoutes[kind])return;const b=document.createElement('button');b.type='button';b.className='btn btn-sm btn-outline-primary mt-2 me-2';b.textContent=label;b.addEventListener('click',()=>inlineOpen(kind,attr));parent.append(b);}
inlineButton(document.getElementById('primary_category_id')?.parentElement,'category','+ Add new category');inlineButton(document.getElementById('brand_id')?.parentElement,'brand','+ Add new brand');inlineButton(document.getElementById('add-variant')?.parentElement,'size','+ Add new size');inlineButton(document.getElementById('add-variant')?.parentElement,'color','+ Add new color');inlineButton(document.getElementById('attributes-container')?.parentElement,'attribute','+ Add new attribute');
const attrContainer=document.getElementById('attributes-container');const attrObserver=new MutationObserver(()=>{attrContainer.querySelectorAll('.mb-3[data-attr-id]').forEach(block=>{if(block.querySelector('[data-inline-value]')||!block.querySelector('select,input[type=radio],input[type=checkbox]')||!inlineRoutes.attribute_value)return;const holder=document.createElement('span');holder.dataset.inlineValue='1';block.append(holder);inlineButton(holder,'attribute_value','+ Add new value',Number(block.dataset.attrId));});});attrObserver.observe(attrContainer,{childList:true,subtree:true});
if(inlineVendor){const b=document.createElement('button');b.type='button';b.className='btn btn-sm btn-outline-secondary mt-2';b.textContent='Check approved requests';inlineStatus.after(b);b.addEventListener('click',async()=>{b.disabled=true;try{for(let i=inlinePending.length-1;i>=0;i--){const {ctx,data}=inlinePending[i],u=new URL(inlineLookup,location.origin);u.searchParams.set('kind',ctx.kind);u.searchParams.set('name',data.name||data.value);if(data.parent_id)u.searchParams.set('parent_id',data.parent_id);if(ctx.attribute_id)u.searchParams.set('attribute_id',ctx.attribute_id);const res=await fetch(u,{headers:{Accept:'application/json'}});if(!res.ok)throw Error('Unable to check approval.');const result=await res.json();if(result.item){inlineApply(ctx.kind,result.item,ctx);inlinePending.splice(i,1);}}inlineMessage(inlinePending.length?`${inlinePending.length} request(s) not yet available.`:'No outstanding requests in this form.');}catch(e){inlineMessage(e.message);}finally{b.disabled=false;}});}


            // Slug preview
            $('#name').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                $('#slug-preview').text(slug || 'product-slug');
                updateSEOPreview();
                $(this).removeClass('is-invalid');
                $('#name-error').text('');
            });

            // Function to load brands based on selected primary category only
            function loadBrandsByPrimaryCategory() {
                let primaryId = $('#primary_category_id').val();

                if (!primaryId) {
                    $('#brand_id').empty().append('<option value="">-- Select Brand --</option>');
                    $('#brand_id').trigger('change');
                    return;
                }

                $('#brand_id').empty().append('<option value="">Loading brands...</option>');
                $('#brand_id').prop('disabled', true);

                // Use the correct route name - match what you defined in routes
                $.ajax({
                    url: editorConfig.brands + '/' + primaryId,
                    type: 'GET',
                    success: function(response) {
                        if (String($('#primary_category_id').val()) !== String(primaryId)) return;
                        $('#brand_id').prop('disabled', false);

                        if (response.success && response.brands.length > 0) {
                            let options = '<option value="">-- Select Brand --</option>';
                            response.brands.forEach(brand => {
                                options +=
                                    `<option value="${brand.id}">${productEscapeHtml(brand.name)} ${brand.code ? '(' + productEscapeHtml(brand.code) + ')' : ''}</option>`;
                            });
                            $('#brand_id').html(options);
                        } else {
                            $('#brand_id').html(
                                '<option value="">-- No brands available for selected category --</option>'
                            );
                        }
                        $('#brand_id').trigger('change');
                    },
                    error: function(xhr) {
                        console.error('Failed to load brands:', xhr);
                        $('#brand_id').prop('disabled', false);
                        $('#brand_id').html('<option value="">-- Error loading brands --</option>');
                    }
                });
            }

            // Load subcategories function
            function loadSubcategories(parentIds, level) {
                if (!parentIds || parentIds.length === 0) return;

                const requestedParents = parentIds.map(String).sort().join(',');
                let promises = [];
                let allSubcategories = [];

                parentIds.forEach(parentId => {
                    promises.push($.ajax({
                        url: editorConfig.categories + '/' + parentId + '/subcategories',
                        type: 'GET',
                        dataType: 'json'
                    }));
                });

                $.when.apply($, promises).done(function(...responses) {
                    if ((selectedCategoriesByLevel[level-1] || []).map(String).sort().join(',') !== requestedParents) return;
                    let responseArray = responses;
                    if (responses.length === 1 && !Array.isArray(responses[0])) {
                        responseArray = [responses];
                    }

                    responseArray.forEach(response => {
                        let data = response[0] || response;
                        if (data && data.subcategories && data.subcategories.length) {
                            data.subcategories.forEach(cat => {
                                if (!allSubcategories.some(c => c.id === cat.id)) {
                                    allSubcategories.push(cat); inlineCategories.set(String(cat.id),{...cat,parent_id:cat.parent_id??null});
                                }
                            });
                        }
                    });

                    if (allSubcategories.length > 0) {
                        $(`.category-level[data-level="${level}"]`).remove();
                        $(`.category-level[data-level="${level + 1}"]`).remove();

                        if (choicesInstances[level]) choicesInstances[level].destroy();

                        let options = '';
                        allSubcategories.forEach(cat => {
                            options += `<option value="${cat.id}">${productEscapeHtml(cat.name)}</option>`;
                        });

                        let levelHtml = `
                    <div class="category-level mt-3 p-3 bg-light rounded border" data-level="${level}">
                        <label class="form-label fw-semibold">Level ${level} Categories (Select Multiple)</label>
                        <select class="form-control category-multi-select" data-level="${level}" multiple>
                            ${options}
                        </select>
                        <small class="text-muted mt-1">You can select multiple categories</small>
                    </div>
                `;
                        $('#category-levels-container').append(levelHtml);

                        const selectElement = $(`.category-multi-select[data-level="${level}"]`)[0];
                        if (selectElement) {
                            let choices = new Choices(selectElement, {
                                removeItemButton: true,
                                removeItems: true,
                                duplicateItemsAllowed: false,
                                placeholder: true,
                                placeholderValue: `Select level ${level} categories`,
                                searchEnabled: true,
                                searchChoices: true,
                                searchResultLimit: 20,
                                shouldSort: true,
                                itemSelectText: '',
                            });
                            choicesInstances[level] = choices;

                            if (selectedCategoriesByLevel[level] && selectedCategoriesByLevel[level]
                                .length) {
                                choices.setValue(selectedCategoriesByLevel[level]);
                            }

                            $(selectElement).on('change', function() {
                                let selectedValues = $(this).val() || [];
                                selectedCategoriesByLevel[level] = selectedValues;

                                for (const key of Object.keys(selectedCategoriesByLevel)) {
                                if (Number(key) > level) delete selectedCategoriesByLevel[key];
                            }
                            for (let deeper = level + 1; deeper < choicesInstances.length; deeper++) {
                                if (choicesInstances[deeper]) choicesInstances[deeper].destroy();
                                delete choicesInstances[deeper];
                            }
                            $('.category-level').filter(function(){ return Number($(this).data('level')) > level; }).remove();

                                if (selectedValues && selectedValues.length > 0) {
                                    loadSubcategories(selectedValues, level + 1);
                                }

                                updateSelectedCategories();
                                loadAttributesForSelectedCategories();
                            });
                        }
                    }

                    updateSelectedCategories();
                    loadAttributesForSelectedCategories();
                }).fail(function(error) {
                    console.error('Failed to load subcategories:', error);
                    $('#category-levels-container').append('<div class="alert alert-danger">Unable to load subcategories. Reselect the category to retry.</div>');
                });
            }

            // Primary category change
            $('#primary_category_id').on('change', function() {
                let categoryId = $(this).val();

                $('#category-levels-container').empty();
                choicesInstances.forEach(instance => {
                    if (instance && instance.destroy) instance.destroy();
                });
                choicesInstances = [];
                selectedCategoriesByLevel = {
                    0: []
                };

                if (categoryId && categoryId !== '') {
                    selectedCategoriesByLevel[0] = [parseInt(categoryId)];
                    loadSubcategories([parseInt(categoryId)], 1);
                    $(this).removeClass('is-invalid');
                    $('#primary_category_id-error').text('');
                    // Load brands when primary category changes
                    loadBrandsByPrimaryCategory();
                } else {
                    $('#category-levels-container').html(
                        '<div class="alert alert-secondary mb-0">Select a primary category first to add additional categories</div>'
                    );
                    // Clear brands when no primary category
                    $('#brand_id').empty().append('<option value="">-- Select Brand --</option>');
                }

                updateSelectedCategories();
                loadAttributesForSelectedCategories();
            });

            function updateSelectedCategories() {
                let allIds = [];
                let primaryId = $('#primary_category_id').val();
                if (primaryId) allIds.push(parseInt(primaryId));

                for (let level in selectedCategoriesByLevel) {
                    if (selectedCategoriesByLevel.hasOwnProperty(level) && level != 0) {
                        selectedCategoriesByLevel[level].forEach(id => {
                            if (!allIds.includes(parseInt(id))) allIds.push(parseInt(id));
                        });
                    }
                }

                $('#selected-additional-categories').val(JSON.stringify(allIds));
            }

            function loadAttributesForSelectedCategories() {
                let categoryIds = [];
                let primaryId = $('#primary_category_id').val();
                if (primaryId) categoryIds.push(parseInt(primaryId));

                for (let level in selectedCategoriesByLevel) {
                    if (selectedCategoriesByLevel.hasOwnProperty(level) && level != 0) {
                        selectedCategoriesByLevel[level].forEach(id => {
                            if (!categoryIds.includes(parseInt(id))) categoryIds.push(parseInt(id));
                        });
                    }
                }

                if (categoryIds.length > 0) {
                    $.ajax({
                        url: editorConfig.attributeUrl,
                        type: 'POST',
                        data: {
                            category_ids: categoryIds,
                            _token: editorConfig.csrf
                        },
                        success: function(response) {
                            renderAttributes(response.attributes);
                        },
                        error: function() {
                            $('#attributes-container').html(
                                '<div class="alert alert-danger">Failed to load attributes.</div>');
                        }
                    });
                } else {
                    $('#attributes-container').html(
                        '<div class="alert alert-secondary">Select categories first to see relevant attributes.</div>'
                    );
                }
            }

            function renderAttributes(attributes) {
                const savedAttributes = new Map(); document.querySelectorAll('#attributes-container [name]').forEach(el=>{if(!savedAttributes.has(el.name))savedAttributes.set(el.name,[]);if(el.type==='checkbox'||el.type==='radio'){if(el.checked)savedAttributes.get(el.name).push(el.value);}else if(el.multiple){savedAttributes.get(el.name).push(...Array.from(el.selectedOptions).map(o=>o.value));}else savedAttributes.get(el.name).push(el.value);});
                if (!attributes || !attributes.length) {
                    $('#attributes-container').html(
                        '<div class="alert alert-secondary">No attributes found for selected categories.</div>');
                    return;
                }

                let html = '';
                attributes.forEach(attr => {
                    html +=
                        `<div class="mb-3" data-attr-id="${attr.id}">
                <label class="form-label">${productEscapeHtml(attr.name)} ${attr.is_required ? '<span class="text-danger">*</span>' : ''}</label>`;

                    if (attr.type === 'text' || attr.type === 'textarea' || attr.type === 'number') {
                        html +=
                            `<input type="${attr.type === 'textarea' ? 'textarea' : 'text'}" class="form-control attribute-input" data-attr-id="${attr.id}" name="attributes[${attr.id}]" placeholder="${productEscapeHtml(attr.placeholder || '')}">`;
                    } else if (attr.type === 'select') {
                        html +=
                            `<select class="form-select attribute-select" data-attr-id="${attr.id}" name="attributes[${attr.id}]">`;
                        html += `<option value="">-- Select ${productEscapeHtml(attr.name)} --</option>`;
                        if (attr.values && attr.values.length) {
                            attr.values.forEach(v => {
                                html +=
                                    `<option value="${productEscapeHtml(v.value)}">${productEscapeHtml(v.display_name || v.label || v.value)}</option>`;
                            });
                        }
                        html += `</select>`;
                    } else if (attr.type === 'multiselect') {
                        html +=
                            `<select class="form-select attribute-multiselect" data-attr-id="${attr.id}" name="attributes[${attr.id}][]" multiple>`;
                        if (attr.values && attr.values.length) {
                            attr.values.forEach(v => {
                                html +=
                                    `<option value="${productEscapeHtml(v.value)}">${productEscapeHtml(v.display_name || v.label || v.value)}</option>`;
                            });
                        }
                        html += `</select>`;
                        html += `<small class="text-muted">Hold Ctrl to select multiple options</small>`;
                    } else if (attr.type === 'color') {
                        html +=
                            `<input type="color" class="form-control attribute-color" data-attr-id="${attr.id}" name="attributes[${attr.id}]" value="#000000">`;
                    } else if (attr.type === 'checkbox') {
                        if (attr.values && attr.values.length) {
                            attr.values.forEach(v => {
                                html += `<div class="form-check">
                            <input type="checkbox" class="form-check-input attribute-checkbox" data-attr-id="${attr.id}" name="attributes[${attr.id}][]" value="${productEscapeHtml(v.value)}" id="attr_${attr.id}_${productEscapeHtml(v.value)}">
                            <label class="form-check-label" for="attr_${attr.id}_${productEscapeHtml(v.value)}">${productEscapeHtml(v.display_name || v.label || v.value)}</label>
                        </div>`;
                            });
                        }
                    } else if (attr.type === 'radio') {
                        if (attr.values && attr.values.length) {
                            attr.values.forEach(v => {
                                html += `<div class="form-check">
                            <input type="radio" class="form-check-input attribute-radio" data-attr-id="${attr.id}" name="attributes[${attr.id}]" value="${productEscapeHtml(v.value)}" id="attr_${attr.id}_${productEscapeHtml(v.value)}">
                            <label class="form-check-label" for="attr_${attr.id}_${productEscapeHtml(v.value)}">${productEscapeHtml(v.display_name || v.label || v.value)}</label>
                        </div>`;
                            });
                        }
                    } else if (attr.type === 'date') {
                        html +=
                            `<input type="date" class="form-control attribute-date" data-attr-id="${attr.id}" name="attributes[${attr.id}]">`;
                    } else {
                        html +=
                            `<input type="text" class="form-control attribute-input" data-attr-id="${attr.id}" name="attributes[${attr.id}]" placeholder="Enter ${productEscapeHtml(attr.name)}">`;
                    }

                    if (attr.help_text) html += `<small class="text-muted">${productEscapeHtml(attr.help_text)}</small>`;
                    html += `<div class="invalid-feedback" id="attributes_${attr.id}-error"></div>`;
                    html += `</div>`;
                });
                $('#attributes-container').html(html);
                document.querySelectorAll('#attributes-container [name]').forEach(el=>{const values=savedAttributes.get(el.name);if(!values)return;if(el.type==='checkbox'||el.type==='radio')el.checked=values.includes(el.value);else if(el.multiple)Array.from(el.options).forEach(o=>o.selected=values.includes(o.value));else if(el.type!=='file')el.value=values[0]??'';});
            }

            // Add Variant
            $('#add-variant').click(function() {
                let colors = inlineColors;
                let sizes = inlineSizes;
                let colorOptions = '<option value="">-- Select --</option>' + colors.map(c =>
                    `<option value="${c.id}">${productEscapeHtml(c.name)}</option>`).join('');
                let sizeOptions = '<option value="">-- Select --</option>' + sizes.map(s =>
                    `<option value="${s.id}">${productEscapeHtml(s.name)}</option>`).join('');

                let newRow = `
            <tr class="variant-row" data-index="${variantCounter}">
                <td><select class="form-select form-select-sm" name="variants[${variantCounter}][color_id]">${colorOptions}</select></td>
                <td><select class="form-select form-select-sm" name="variants[${variantCounter}][size_id]">${sizeOptions}</select></td>
                <td><input type="text" class="form-control form-control-sm" name="variants[${variantCounter}][sku]" placeholder="SKU"></td>
                <td><input type="number" step="0.01" class="form-control form-control-sm" name="variants[${variantCounter}][price]" placeholder="Price"></td>
                <td><input type="number" step="0.01" class="form-control form-control-sm" name="variants[${variantCounter}][compare_price]" placeholder="Compare price"></td>
                <td><input type="number" step="0.01" class="form-control form-control-sm" name="variants[${variantCounter}][wholesale_price]" placeholder="Wholesale"></td>
                <td><input type="number" class="form-control form-control-sm" name="variants[${variantCounter}][stock_quantity]" placeholder="Stock" value="0"></td>
                <td>
                    <input type="file" class="form-control form-control-sm variant-image" data-index="${variantCounter}" name="variants[${variantCounter}][image]" accept="image/*">
                    <div class="variant-image-preview mt-1" id="variant-preview-${variantCounter}" style="display: none;">
                        <img src="" style="max-width: 50px; max-height: 50px;" class="rounded">
                    </div>
                </td>
                <td><input type="text" class="form-control form-control-sm" name="variants[${variantCounter}][image_alt]" placeholder="Alt text"></td>
                <td><button type="button" class="btn btn-sm btn-danger remove-variant"><i class="ti ti-trash"></i></button></td>
            </tr>
        `;
                $('#variants-tbody').append(newRow);
                variantCounter++;
            });

            // Variant image preview
            $(document).on('change', '.variant-image', function() {
                let index = $(this).data('index');
                let file = this.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $(`#variant-preview-${index}`).show().find('img').attr('src', e.target.result);
                    };
                    reader.readAsDataURL(file);
                }
            });

            $(document).on('click', '.remove-variant', function() {
                $(this).closest('tr').remove();
            });

            // Tier pricing
            let tierCount = 0;
            $('#add-tier').click(function() {
                let newRow = `<tr class="tier-row">
            <td><input type="number" class="form-control form-control-sm" name="tier_prices[${tierCount}][min_quantity]" placeholder="Min"></td>
            <td><input type="number" class="form-control form-control-sm" name="tier_prices[${tierCount}][max_quantity]" placeholder="Max"></td>
            <td><input type="number" step="0.01" class="form-control form-control-sm" name="tier_prices[${tierCount}][price]" placeholder="Price"></td>
            <td><button type="button" class="btn btn-sm btn-danger remove-tier"><i class="ti ti-trash"></i></button></td>
        </tr>`;
                $('#tiers-tbody').append(newRow);
                tierCount++;
            });
            $(document).on('click', '.remove-tier', function() {
                $(this).closest('tr').remove();
            });

            // Highlights
            $('#add-highlight').click(function() {
                let newRow =
                    `<div class="input-group mb-2 highlight-row"><input type="text" class="form-control" name="highlights[]" placeholder="e.g., 16GB RAM"><button type="button" class="btn btn-danger remove-highlight"><i class="ti ti-trash"></i></button></div>`;
                $('#highlights-container').append(newRow);
            });
            $(document).on('click', '.remove-highlight', function() {
                $(this).closest('.highlight-row').remove();
            });

            // Videos
            let videoCount = 1;
            $('#add-video').click(function() {
                let newRow = `<div class="video-row row mb-2">
            <div class="col-md-5"><input type="url" class="form-control" name="videos[${videoCount}][url]" placeholder="Video URL"></div>
            <div class="col-md-5"><input type="text" class="form-control" name="videos[${videoCount}][title]" placeholder="Title"></div>
            <div class="col-md-2"><button type="button" class="btn btn-danger remove-video"><i class="ti ti-trash"></i></button></div>
        </div>`;
                $('#videos-container').append(newRow);
                videoCount++;
            });
            $(document).on('click', '.remove-video', function() {
                $(this).closest('.video-row').remove();
            });

            // Images preview
            let imageCounter = 0;
            let imageFiles = [];
            let mainImageIndex = null;

            $('#images_input').on('change', function(e) {
                const files = Array.from(e.target.files);
                const container = $('#images-preview-container');

                files.forEach((file, idx) => {
                    if (file.type.startsWith('image/')) {
                        if (imageFiles.filter(Boolean).length >= 30) { Swal.fire({icon: "warning", text: "Maximum 30 product images."}); return; }
                    imageFiles.push(file);
                        const reader = new FileReader();
                        const currentIndex = imageCounter;
                    if (mainImageIndex === null) mainImageIndex = currentIndex;

                        reader.onload = function(ev) {
                            const isMain = mainImageIndex === currentIndex;
                            const previewHtml = `
                        <div class="col-md-3 image-preview-item mb-3" data-index="${currentIndex}">
                            <div class="border rounded p-2 text-center">
                                <img src="${ev.target.result}" class="img-fluid rounded mb-2" style="height: 120px; object-fit: cover; width: 100%;">
                                <div class="form-check mt-2">
                                    <input type="radio" name="main_image_index" value="${currentIndex}" class="form-check-input main-image-radio" ${isMain ? 'checked' : ''}>
                                    <label class="form-check-label small">Main Image</label>
                                </div>
                                <input type="text" name="images_alt[${currentIndex}]" class="form-control form-control-sm mt-2" placeholder="Alt text">
                                <button type="button" class="btn btn-sm btn-danger mt-2 remove-image-btn" data-index="${currentIndex}">Remove</button>
                            </div>
                        </div>
                    `;
                            container.append(previewHtml);

                            if (mainImageIndex === currentIndex) {
                                $('.main-image-radio').prop('checked', false);
                                $(`.main-image-radio[value="${currentIndex}"]`).prop('checked',
                                    true);
                            }
                        };
                        reader.readAsDataURL(file);
                        imageCounter++;
                    }
                });
                $(this).val('');
            });

            $(document).on('change', '.main-image-radio', function() {
                mainImageIndex = parseInt($(this).val());
            });

            $(document).on('click', '.remove-image-btn', function() {
                const index = $(this).data('index');
                $(`.image-preview-item[data-index="${index}"]`).remove();
                imageFiles[index] = null;

                if (mainImageIndex === index) {
                    mainImageIndex = null;
                    const firstRadio = $('.main-image-radio').first();
                    if (firstRadio.length) {
                        firstRadio.prop('checked', true);
                        mainImageIndex = parseInt(firstRadio.val());
                    }
                }
            });

            // OG image preview
            $('#og_image').on('change', function(e) {
                let file = e.target.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(ev) {
                        $('#ogImagePreview').html(
                            `<img src="${ev.target.result}" class="img-fluid rounded border" style="max-height: 100px;">`
                        );
                    };
                    reader.readAsDataURL(file);
                }
                $(this).removeClass('is-invalid');
                $('#og_image-error').text('');
            });

            function updateSEOPreview() {
                let title = $('#meta_title').val() || $('#name').val() || 'Product Name';
                let desc = $('#meta_description').val() || $('#short_description').val() || $('#description')
                    .val() || 'Product description will appear here...';
                let slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    'product-slug';
                $('#seo-preview-title').text(title.substring(0, 70));
                $('#seo-preview-url').text(editorConfig.productUrl + '/' + slug);
                $('#seo-preview-desc').text(desc.substring(0, 160));
            }

            $('#meta_title').on('keyup', function() {
                let len = $(this).val().length;
                $('#metaTitleCount').text(len + '/70 characters');
                if (len > 70) $('#metaTitleCount').addClass('text-danger');
                else $('#metaTitleCount').removeClass('text-danger');
                updateSEOPreview();
                $(this).removeClass('is-invalid');
                $('#meta_title-error').text('');
            });

            $('#meta_description').on('keyup', function() {
                let len = $(this).val().length;
                $('#metaDescCount').text(len + '/160 characters');
                if (len > 160) $('#metaDescCount').addClass('text-danger');
                else $('#metaDescCount').removeClass('text-danger');
                updateSEOPreview();
                $(this).removeClass('is-invalid');
                $('#meta_description-error').text('');
            });

            // Remove error on input
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');

                let fieldName = $(this).attr('name');
                if (fieldName) {
                    // Try to find error by ID without brackets
                    let safeName = fieldName.replace(/[\[\]]/g, '');
                    let $errorById = $(`#${safeName}-error`);

                    if ($errorById.length) {
                        $errorById.text('');
                    } else {
                        // Try to find error by data attribute
                        let $errorByData = $(`[data-error-for="${fieldName}"]`);
                        if ($errorByData.length) {
                            $errorByData.text('');
                        } else {
                            // Fallback: find error in parent container
                            $(this).closest('.mb-3').find('.invalid-feedback').text('');
                        }
                    }
                }
            });

            // Form submission
            let formSubmitting = false;
            $('#productForm').on('submit', function(e) {
                e.preventDefault();
                if (formSubmitting) return;

                let isValid = true;
                if (!$('#name').val().trim()) {
                    $('#name').addClass('is-invalid');
                    $('#name-error').text('Product name is required');
                    isValid = false;
                }
                if (!$('#price').val()) {
                    $('#price').addClass('is-invalid');
                    $('#price-error').text('Price is required');
                    isValid = false;
                }
                if (!$('#primary_category_id').val()) {
                    $('#primary_category_id').addClass('is-invalid');
                    $('#primary_category_id-error').text('Primary category is required');
                    isValid = false;
                }

                if (!isValid) {
                    const pane = $('.is-invalid:first').closest('.tab-pane').attr('id');
                    if (pane && window.bootstrap) { const tab = document.querySelector('[data-bs-target="#'+pane+'"]'); if(tab) bootstrap.Tab.getOrCreateInstance(tab).show(); }
                    $('html, body').animate({
                        scrollTop: $('.is-invalid:first').offset().top - 100
                    }, 500);
                    return;
                }

                formSubmitting = true;
                let btn = $('#submitBtn');
                let originalText = btn.html();
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...');
                btn.prop('disabled', true);

                let formData = new FormData(this);
            // Rebuild manually managed uploads without duplicate fields or empty file entries.
            for (const key of Array.from(formData.keys())) {
                if (/^(?:new_)?images(?:_alt|_is_main)?(?:\[|$)/.test(key) || /^additional_categories(?:\[|$)/.test(key)) formData.delete(key);
            }

                // Add primary category
                let primaryCategory = $('#primary_category_id').val();
                if (primaryCategory) formData.set('primary_category_id', primaryCategory);

                // Add all additional categories
                let allAdditionalCategories = [];
                for (let level in selectedCategoriesByLevel) {
                    if (selectedCategoriesByLevel.hasOwnProperty(level) && level != 0) {
                        selectedCategoriesByLevel[level].forEach(id => {
                            if (!allAdditionalCategories.includes(id)) allAdditionalCategories.push(
                                id);
                        });
                    }
                }
                allAdditionalCategories.forEach(id => formData.append('additional_categories[]', id));

                // Add all categories for attributes
                let allCategories = [primaryCategory, ...allAdditionalCategories];
                allCategories.forEach(id => formData.append('categories[]', id));

                // Process tags - combine select2 tags and comma separated input
                let selectedTagIds = $('#tags_select').val() || [];
                let commaTags = $('#tags_input').val().trim();
                let newTags = [];

                if (commaTags) {
                    newTags = commaTags.split(',').map(tag => tag.trim()).filter(tag => tag !== '');
                }

                // Add selected tag IDs
                selectedTagIds.forEach(id => formData.append('tags[]', id));

                // Add new tags as strings (will be created in controller)
                newTags.forEach(tag => formData.append('new_tags[]', tag));

                // Named attribute inputs are already included in FormData.

            // Add images
                imageFiles.forEach((file, index) => {
                    if (file) {
                        formData.append(`images[]`, file);
                        let altText = $(`input[name="images_alt[${index}]"]`).val();
                        formData.append(`images_alt[]`, altText || '');
                        let isMain = $(`.main-image-radio[value="${index}"]`).is(':checked');
                        formData.append(`images_is_main[]`, isMain ? '1' : '0');
                    }
                });

                $.ajax({
                    url: editorConfig.saveUrl,
                    type: 'POST',
                    data: formData,
                    dataType: "json",
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': editorConfig.csrf
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href =
                                    editorConfig.indexUrl;
                            });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON?.errors || {};
                        const messages = Object.values(errors).flat();
                        Swal.fire({icon:'error', title:'Please correct the product details', text:messages.join(' • ') || xhr.responseJSON?.message || 'Validation failed.'});

                            // Clear previous errors
                            $('.is-invalid').removeClass('is-invalid');
                            $('.invalid-feedback').text('');

                            // Loop through each error
                            for (let field in errors) {
                                let message = errors[field][0];

                                // Handle tags field - the problematic one
                                if (field === 'tags_select' || field === 'tags_select[]' ||
                                    field === 'tags') {
                                    $('#tags_select').addClass('is-invalid');
                                    $('#tags-error').text(message);
                                    continue;
                                }

                                // Handle attributes
                                if (field.startsWith('attributes')) {
                                    let match = field.match(/attributes\[(\d+)\]/);
                                    if (match && match[1]) {
                                        let attrId = match[1];
                                        $(`#attributes_${attrId}-error`).text(message);
                                        $(`[data-attr-id="${attrId}"]`).addClass('is-invalid');
                                    }
                                    continue;
                                }

                                // Try to find the input element by name attribute
                                const parts = field.split('.');
                            const bracketName = parts[0] + parts.slice(1).map(part => `[${part}]`).join('');
                            let $input = $('#productForm :input').filter(function(){return this.name === field || this.name === bracketName;});

                                if ($input.length) {
                                    $input.addClass('is-invalid');

                                    // Find the error container - NEVER use the field name with brackets
                                    let $errorContainer = $input.closest('.mb-3').find(
                                        '.invalid-feedback');

                                    if ($errorContainer.length) {
                                        $errorContainer.text(message);
                                    } else {
                                        // Try to find by ID without brackets
                                        let cleanId = field.replace(/[\[\]]/g, '');
                                        let $errorById = $(`#${cleanId}-error`);
                                        if ($errorById.length) {
                                            $errorById.text(message);
                                        }
                                    }
                                } else {
                                    // Handle specific fields that might not be found by name
                                    switch (field) {
                                        case 'primary_category_id':
                                            $('#primary_category_id').addClass('is-invalid');
                                            $('#primary_category_id-error').text(message);
                                            break;
                                        case 'additional_categories':
                                            $('#additional_categories-error').text(message);
                                            break;
                                        case 'images':
                                            $('#images-error').text(message);
                                            break;
                                        case 'name':
                                            $('#name').addClass('is-invalid');
                                            $('#name-error').text(message);
                                            break;
                                        case 'price':
                                            $('#price').addClass('is-invalid');
                                            $('#price-error').text(message);
                                            break;
                                        case 'sku':
                                            $('#sku').addClass('is-invalid');
                                            $('#sku-error').text(message);
                                            break;
                                        case 'brand_id':
                                            $('#brand_id').addClass('is-invalid');
                                            $('#brand_id-error').text(message);
                                            break;
                                        case 'vendor_id':
                                            $('#vendor_id').addClass('is-invalid');
                                            $('#vendor_id-error').text(message);
                                            break;
                                        case 'meta_title':
                                            $('#meta_title').addClass('is-invalid');
                                            $('#meta_title-error').text(message);
                                            break;
                                        case 'meta_description':
                                            $('#meta_description').addClass('is-invalid');
                                            $('#meta_description-error').text(message);
                                            break;
                                        case 'canonical_url':
                                            $('#canonical_url').addClass('is-invalid');
                                            $('#canonical_url-error').text(message);
                                            break;
                                        default:
                                            console.log('Unhandled field:', field, message);
                                    }
                                }
                            }

                            // Scroll to first error
                            let firstError = $('.is-invalid:first');
                            if (firstError.length) {
                            const pane = firstError.closest('.tab-pane').attr('id');
                            if (pane && window.bootstrap) { const tab = document.querySelector('[data-bs-target="#'+pane+'"]'); if(tab) bootstrap.Tab.getOrCreateInstance(tab).show(); }
                                $('html, body').animate({
                                    scrollTop: firstError.offset().top - 100
                                }, 500);
                            }
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message ||
                                    'Something went wrong.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    },
                    complete: function() {
                        formSubmitting = false;
                        btn.html(originalText);
                        btn.prop('disabled', false);
                    }
                });
            });

            updateSEOPreview();
        });
    