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
                width: '100%'
            });

            // Initialize Choices.js for tags
            const tagsSelect = document.getElementById('tags_select');
            if (tagsSelect) {
                new Choices(tagsSelect, {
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
                });
            }

            let choicesInstances = {};
            let tempSelectedCategories = [];
            let existingAttributeValues = editorConfig.existingAttributeValues;

            // Function to load brands based on selected primary category
            function loadBrandsByPrimaryCategory() {
                let primaryId = $('#primary_category_id').val();

                if (!primaryId) {
                    return;
                }

                let currentBrandId = $('#brand_id').val();

                $.ajax({
                    url: editorConfig.brands + '/' + primaryId,
                    type: 'GET',
                    success: function(response) {
                        if (response.success && response.brands.length > 0) {
                            let options = '<option value="">-- Select Brand --</option>';
                            response.brands.forEach(brand => {
                                let selected = (currentBrandId == brand.id) ? 'selected' : '';
                                options +=
                                    `<option value="${brand.id}" ${selected}>${productEscapeHtml(brand.name)} ${brand.code ? '(' + productEscapeHtml(brand.code) + ')' : ''}</option>`;
                            });
                            $('#brand_id').html(options);
                        } else {
                            $('#brand_id').html('<option value="">-- No brands available --</option>');
                        }
                        $('#brand_id').trigger('change');
                    },
                    error: function(xhr) {
                        console.error('Failed to load brands:', xhr);
                    }
                });
            }

            // ========== PRIMARY CATEGORY FUNCTIONS ==========
            $('#editPrimaryCategoryBtn').click(function() {
                $('#primary-category-view').hide();
                $('#primary-category-edit').show();
            });

            $('#cancelPrimaryCategoryBtn').click(function() {
                $('#primary-category-edit').hide();
                $('#primary-category-view').show();
            });

            $('#savePrimaryCategoryBtn').click(function() {
                let selectedId = $('#primary_category_id').val();
                let selectedName = $('#primary_category_id option:selected').text();

                if (selectedId) {
                    $('#primary-category-view').html(`
                        <div class="d-flex align-items-center">
                            <i class="ti ti-folder text-primary fs-4 me-2"></i>
                            <div>
                                <strong class="fs-5">${selectedName}</strong>
                            </div>
                        </div>
                    `);
                    // Load brands when primary category changes
                    loadBrandsByPrimaryCategory();
                }
                $('#primary-category-edit').hide();
                $('#primary-category-view').show();
            });

            // Load brands on page load based on existing primary category
            loadBrandsByPrimaryCategory();

            // ========== ADDITIONAL CATEGORIES FUNCTIONS ==========
            $('#editAdditionalCategoriesBtn').click(function() {
                let primaryId = $('#primary_category_id').val();
                if (!primaryId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning!',
                        text: 'Please select a primary category first.',
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                }

                tempSelectedCategories = [];
                $('#additional-categories-list .badge').each(function() {
                    let id = $(this).data('category-id');
                    if (id) tempSelectedCategories.push(parseInt(id));
                });

                $('#additional-categories-view').hide();
                $('#additional-categories-edit').show();

                loadCategorySelectionInterface(primaryId);
            });

            $('#cancelAdditionalCategoriesBtn').click(function() {
                $('#additional-categories-edit').hide();
                $('#additional-categories-view').show();
            });

            $('#saveAdditionalCategoriesBtn').click(function() {
                let allSelectedIds = [];
                for (let level in choicesInstances) {
                    if (choicesInstances[level]) {
                        let selectedValues = $(`.category-multi-select-edit[data-level="${level}"]`)
                            .val() || [];
                        allSelectedIds.push(...selectedValues);
                    }
                }

                allSelectedIds = [...new Set(allSelectedIds)];

                if (allSelectedIds.length > 0) {
                    $.ajax({
                        url: editorConfig.categoryNames,
                        type: 'POST',
                        data: {
                            ids: allSelectedIds,
                            _token: editorConfig.csrf
                        },
                        success: function(response) {
                            let html =
                                '<div class="d-flex flex-wrap gap-2" id="additional-categories-list">';
                            response.categories.forEach(cat => {
                                html += `<span class="badge bg-secondary fs-6 p-2" data-category-id="${cat.id}">
                                    <i class="ti ti-folder"></i> ${productEscapeHtml(cat.name)}
                                    <input type="hidden" name="additional_categories[]" value="${cat.id}">
                                </span>`;
                            });
                            html += '</div>';
                            $('#additional-categories-view').html(html);
                            $('#additional-categories-edit').hide();
                            $('#additional-categories-view').show();

                            Swal.fire({
                                icon: 'success',
                                title: 'Saved!',
                                text: 'Additional categories updated successfully.',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        }
                    });
                } else {
                    $('#additional-categories-view').html(
                        '<div class="text-muted" id="additional-categories-empty">No additional categories selected</div>'
                    );
                    $('#additional-categories-edit').hide();
                    $('#additional-categories-view').show();
                    $('input[name="additional_categories[]"]').remove();
                }
            });

            function loadCategorySelectionInterface(primaryId) {
                $('#category-selection-container').html(
                    '<div class="text-center p-4"><div class="spinner-border text-primary"></div><p>Loading categories...</p></div>'
                );

                for (let level in choicesInstances) {
                    if (choicesInstances[level]) {
                        try {
                            choicesInstances[level].destroy();
                        } catch (e) {}
                    }
                }
                choicesInstances = {};

                loadSubcategoriesForEdit(primaryId, 1);
            }

            function loadSubcategoriesForEdit(parentId, level) {
                if (!parentId) return;

                $.ajax({
                    url: editorConfig.categories + '/' + parentId + '/subcategories',
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        if (response.subcategories && response.subcategories.length > 0) {
                            $(`.category-level-edit[data-level="${level}"]`).remove();

                            let options = '<option value="">-- Select --</option>';
                            response.subcategories.forEach(cat => {
                                let selected = tempSelectedCategories.includes(cat.id) ?
                                    'selected' : '';
                                options +=
                                    `<option value="${cat.id}" ${selected}>${productEscapeHtml(cat.name)}</option>`;
                            });

                            let levelHtml = `
                                <div class="category-level-edit mt-3 p-3 bg-light rounded border" data-level="${level}">
                                    <label class="form-label fw-semibold">Level ${level} Categories (Select Multiple)</label>
                                    <select class="form-control category-multi-select-edit" data-level="${level}" multiple style="width: 100%;">
                                        ${options}
                                    </select>
                                    <small class="text-muted mt-1">You can select multiple categories</small>
                                </div>
                            `;

                            if (level === 1) {
                                $('#category-selection-container').html(levelHtml);
                            } else {
                                $('#category-selection-container').append(levelHtml);
                            }

                            const selectElement = $(
                                `.category-multi-select-edit[data-level="${level}"]`)[0];
                            if (selectElement) {
                                let choices = new Choices(selectElement, {
                                    removeItemButton: true,
                                    removeItems: true,
                                    duplicateItemsAllowed: false,
                                    placeholder: true,
                                    placeholderValue: `Select level ${level} categories`,
                                    searchEnabled: true,
                                    searchChoices: true,
                                    searchResultLimit: 50,
                                    shouldSort: true,
                                    itemSelectText: '',
                                });
                                choicesInstances[level] = choices;

                                let preselected = tempSelectedCategories.filter(id =>
                                    response.subcategories.some(cat => cat.id == id)
                                );
                                if (preselected.length > 0) {
                                    choices.setValue(preselected.map(String));
                                }

                                $(selectElement).on('change', function() {
                                    let selectedValues = $(this).val() || [];
                                    tempSelectedCategories = [...new Set([...
                                        tempSelectedCategories, ...selectedValues
                                        .map(Number)
                                    ])];

                                    $(`.category-level-edit[data-level="${level + 1}"]`)
                                        .remove();
                                    if (choicesInstances[level + 1]) {
                                        try {
                                            choicesInstances[level + 1].destroy();
                                        } catch (e) {}
                                        delete choicesInstances[level + 1];
                                    }

                                    if (selectedValues && selectedValues.length === 1) {
                                        loadSubcategoriesForEdit(selectedValues[0], level + 1);
                                    }
                                });
                            }
                        } else if (level === 1) {
                            $('#category-selection-container').html(
                                '<div class="alert alert-info">No subcategories available for this primary category.</div>'
                            );
                        }
                    },
                    error: function(xhr) {
                        console.error('Failed to load subcategories:', xhr);
                        $('#category-selection-container').html(
                            '<div class="alert alert-danger">Failed to load categories.</div>');
                    }
                });
            }

            // ========== ATTRIBUTES FUNCTIONS ==========
            let originalAttributesHtml = '';

            function loadAttributesForEdit() {
                let categoryIds = [];
                let primaryId = $('#primary_category_id').val();

                if (primaryId) {
                    categoryIds.push(parseInt(primaryId));
                }

                $('#additional-categories-list .badge').each(function() {
                    let catId = $(this).data('category-id');
                    if (catId && !categoryIds.includes(parseInt(catId))) {
                        categoryIds.push(parseInt(catId));
                    }
                });

                if (categoryIds.length === 0) {
                    $('#attributes-edit-mode').html(
                        '<div class="alert alert-warning">Please select a primary category first.</div>');
                    return;
                }

                $('#attributes-edit-mode').html(
                    '<div class="text-center p-4"><div class="spinner-border text-primary"></div><p>Loading attributes...</p></div>'
                );
                $('#attributes-edit-mode').show();
                if ($('#attributes-view-mode').length) $('#attributes-view-mode').hide();

                $.ajax({
                    url: editorConfig.attributeUrl,
                    type: 'POST',
                    data: {
                        category_ids: categoryIds,
                        _token: editorConfig.csrf
                    },
                    success: function(response) {
                        if (response.attributes && response.attributes.length > 0) {
                            renderAttributesForEdit(response.attributes);
                        } else {
                            $('#attributes-edit-mode').html(
                                '<div class="alert alert-info">No attributes found for the selected categories.</div>'
                            );
                        }
                    },
                    error: function(xhr) {
                        console.error('Failed to load attributes:', xhr);
                        $('#attributes-edit-mode').html(
                            '<div class="alert alert-danger">Failed to load attributes. Please try again.</div>'
                        );
                    }
                });
            }

            function renderAttributesForEdit(attributes) {
                if ($('#attributes-view-mode').length) {
                    originalAttributesHtml = $('#attributes-view-mode').html();
                }

                let existingValues = {};
                $('#attributes-view-mode input[type="hidden"]').each(function() {
                    let name = $(this).attr('name');
                    let match = name.match(/attributes\[(\d+)\]/);
                    if (match) {
                        existingValues[match[1]] = $(this).val();
                    }
                });

                let html =
                    '<div class="row"><div class="col-12"><h6 class="mb-3">Edit Product Attributes</h6><p class="text-muted small mb-3">Modify the attribute values below. These will be saved when you click "Update Product".</p></div>';

                attributes.forEach(attr => {
                    let existingValue = existingValues[attr.id] || '';

                    if (existingValue && (existingValue.startsWith('[') || existingValue.startsWith('{'))) {
                        try {
                            let parsed = JSON.parse(existingValue);
                            if (Array.isArray(parsed)) {
                                existingValue = parsed;
                            }
                        } catch (e) {}
                    }

                    html +=
                        `<div class="col-md-6 mb-3" data-attr-id="${attr.id}">
                        <label class="form-label fw-semibold">${productEscapeHtml(attr.name)} ${attr.is_required ? '<span class="text-danger">*</span>' : ''}</label>`;

                    if (attr.type === 'text' || attr.type === 'textarea') {
                        html +=
                            `<textarea class="form-control attribute-field" name="attributes[${attr.id}]" rows="3" placeholder="Enter ${productEscapeHtml(attr.name)}">${productEscapeHtml(existingValue)}</textarea>`;
                    } else if (attr.type === 'number') {
                        html +=
                            `<input type="number" step="any" class="form-control attribute-field" name="attributes[${attr.id}]" value="${productEscapeHtml(existingValue)}" placeholder="Enter ${productEscapeHtml(attr.name)}">`;
                    } else if (attr.type === 'select') {
                        html += `<select class="form-select attribute-field" name="attributes[${attr.id}]">
                            <option value="">-- Select ${productEscapeHtml(attr.name)} --</option>`;
                        if (attr.values && attr.values.length) {
                            attr.values.forEach(v => {
                                let selected = (existingValue == v.value) ? 'selected' : '';
                                html +=
                                    `<option value="${productEscapeHtml(v.value)}" ${selected}>${productEscapeHtml(v.display_name || v.label || v.value)}</option>`;
                            });
                        }
                        html += `</select>`;
                    } else if (attr.type === 'multiselect') {
                        let existingArray = Array.isArray(existingValue) ? existingValue : (existingValue ?
                            [existingValue] : []);
                        html +=
                            `<select class="form-select attribute-field" name="attributes[${attr.id}][]" multiple style="height: auto; min-height: 100px;">`;
                        if (attr.values && attr.values.length) {
                            attr.values.forEach(v => {
                                let selected = existingArray.includes(v.value) ? 'selected' : '';
                                html +=
                                    `<option value="${productEscapeHtml(v.value)}" ${selected}>${productEscapeHtml(v.display_name || v.label || v.value)}</option>`;
                            });
                        }
                        html += `</select>`;
                        html +=
                            `<small class="text-muted">Hold Ctrl/Cmd to select multiple options</small>`;
                    } else if (attr.type === 'checkbox') {
                        let existingArray = Array.isArray(existingValue) ? existingValue : (existingValue ?
                            [existingValue] : []);
                        if (attr.values && attr.values.length) {
                            html +=
                                `<div class="border p-2 rounded" style="max-height: 150px; overflow-y: auto;">`;
                            attr.values.forEach(v => {
                                let checked = existingArray.includes(v.value) ? 'checked' : '';
                                html += `<div class="form-check">
                                    <input type="checkbox" class="form-check-input attribute-field" name="attributes[${attr.id}][]" value="${productEscapeHtml(v.value)}" id="attr_${attr.id}_${productEscapeHtml(v.value)}" ${checked}>
                                    <label class="form-check-label" for="attr_${attr.id}_${productEscapeHtml(v.value)}">${productEscapeHtml(v.display_name || v.label || v.value)}</label>
                                </div>`;
                            });
                            html += `</div>`;
                        }
                    } else if (attr.type === 'radio') {
                        if (attr.values && attr.values.length) {
                            attr.values.forEach(v => {
                                let checked = (existingValue == v.value) ? 'checked' : '';
                                html += `<div class="form-check">
                                    <input type="radio" class="form-check-input attribute-field" name="attributes[${attr.id}]" value="${productEscapeHtml(v.value)}" id="attr_${attr.id}_${productEscapeHtml(v.value)}" ${checked}>
                                    <label class="form-check-label" for="attr_${attr.id}_${productEscapeHtml(v.value)}">${productEscapeHtml(v.display_name || v.label || v.value)}</label>
                                </div>`;
                            });
                        }
                    } else if (attr.type === 'color') {
                        html += `<div class="d-flex gap-2">
                            <input type="color" class="form-control attribute-field" style="width: 60px; height: 38px;" name="attributes[${attr.id}]" value="${productEscapeHtml(existingValue) || '#000000'}">
                            <input type="text" class="form-control" value="${productEscapeHtml(existingValue) || '#000000'}" onchange="this.previousElementSibling.value=this.value">
                        </div>`;
                    } else if (attr.type === 'date') {
                        html +=
                            `<input type="date" class="form-control attribute-field" name="attributes[${attr.id}]" value="${productEscapeHtml(existingValue)}">`;
                    } else {
                        html +=
                            `<input type="text" class="form-control attribute-field" name="attributes[${attr.id}]" value="${productEscapeHtml(existingValue)}" placeholder="Enter ${productEscapeHtml(attr.name)}">`;
                    }

                    if (attr.help_text) {
                        html +=
                            `<small class="text-muted d-block mt-1">${productEscapeHtml(attr.help_text)}</small>`;
                    }
                    html += `</div>`;
                });

                html += `<div class="col-12 mt-3">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-success" id="saveAttributesBtn">
                            <i class="ti ti-check"></i> Save Changes
                        </button>
                        <button type="button" class="btn btn-secondary" id="cancelAttributesBtn">
                            <i class="ti ti-x"></i> Cancel
                        </button>
                    </div>
                    <p class="text-muted small mt-2"><i class="ti ti-info-circle"></i> Click "Save Changes" to apply your attribute changes. Then click "Update Product" to save everything.</p>
                </div>`;
                html += '</div>';

                $('#attributes-edit-mode').html(html);
            }

            $('#editAttributesBtn, #loadAttributesBtn').click(function() {
                let primaryId = $('#primary_category_id').val();
                if (!primaryId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning!',
                        text: 'Please select a primary category first to load attributes.',
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                }
                loadAttributesForEdit();
            });

            $(document).on('click', '#saveAttributesBtn', function() {
                let attributeValues = {};
                let attributeFields = $('#attributes-edit-mode .attribute-field');

                attributeFields.each(function() {
                    let name = $(this).attr('name');
                    let value = $(this).val();

                    if (name && name.startsWith('attributes[')) {
                        if ($(this).is('select[multiple]')) {
                            value = $(this).val() || [];
                        } else if ($(this).is(':checkbox') && !$(this).is(':checked')) {
                            return;
                        }
                        attributeValues[name] = value;
                    }
                });

                let viewModeHtml = '<div class="row" id="attributes-view-mode">';
                let attributeNames = {};

                $('#attributes-edit-mode .col-md-6').each(function() {
                    let label = $(this).find('.form-label').clone();
                    label.find('.text-danger').remove();
                    let attrName = label.text().trim();
                    let attrId = $(this).data('attr-id');
                    if (attrId) {
                        attributeNames[attrId] = attrName;
                    }
                });

                attributeFields.each(function() {
                    let name = $(this).attr('name');
                    let match = name.match(/attributes\[(\d+)\](.*)/);

                    if (match) {
                        let attrId = match[1];
                        let isArray = match[2] === '[]';
                        let value = $(this).val();

                        if (isArray && value && value.length) {
                            let displayValue = Array.isArray(value) ? value.join(', ') : value;
                            viewModeHtml += `
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">${productEscapeHtml(attributeNames[attrId] || 'Attribute')}</label>
                                    <div class="form-control bg-light">${productEscapeHtml(displayValue)}</div>
                                    <input type="hidden" name="attributes[${attrId}]" value='${JSON.stringify(value)}'>
                                </div>
                            `;
                        } else if (value && value !== '') {
                            viewModeHtml += `
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">${productEscapeHtml(attributeNames[attrId] || 'Attribute')}</label>
                                    <div class="form-control bg-light">${productEscapeHtml(value)}</div>
                                    <input type="hidden" name="attributes[${attrId}]" value="${productEscapeHtml(value)}">
                                </div>
                            `;
                        }
                    }
                });

                viewModeHtml +=
                    '</div><div class="mt-3"><button type="button" class="btn btn-sm btn-primary" id="editAttributesBtn"><i class="ti ti-edit"></i> Edit Attributes</button></div>';
                $('#attributes-container').html(viewModeHtml);
                $('#editAttributesBtn').click(function() {
                    loadAttributesForEdit();
                });

                Swal.fire({
                    icon: 'success',
                    title: 'Saved!',
                    text: 'Attribute changes have been applied. Click "Update Product" to save permanently.',
                    timer: 2000,
                    showConfirmButton: false
                });
            });

            $(document).on('click', '#cancelAttributesBtn', function() {
                if (originalAttributesHtml) {
                    $('#attributes-container').html(originalAttributesHtml);
                    $('#editAttributesBtn').click(function() {
                        loadAttributesForEdit();
                    });
                } else {
                    location.reload();
                }
            });

            function escapeHtml(str) {
                if (!str) return '';
                return String(str).replace(/[&<>]/g, function(m) {
                    if (m === '&') return '&amp;';
                    if (m === '<') return '&lt;';
                    if (m === '>') return '&gt;';
                    return m;
                });
            }

            // ========== OTHER FUNCTIONS ==========
            $('#add-highlight').click(function() {
                let newRow = `<div class="input-group mb-2 highlight-row">
                    <input type="text" class="form-control" name="highlights[]" placeholder="e.g., 16GB RAM">
                    <button type="button" class="btn btn-danger remove-highlight"><i class="ti ti-trash"></i></button>
                </div>`;
                $('#highlights-container').append(newRow);
            });

            $(document).on('click', '.remove-highlight', function() {
                $(this).closest('.highlight-row').remove();
            });

            let variantCounter = editorConfig.variantCounter;
            $('#add-variant').click(function() {
                let colors = editorConfig.colors;
                let sizes = editorConfig.sizes;
                let colorOptions = '<option value="">-- Select --</option>' + colors.map(c =>
                    `<option value="${c.id}">${productEscapeHtml(c.name)}</option>`).join('');
                let sizeOptions = '<option value="">-- Select --</option>' + sizes.map(s =>
                    `<option value="${s.id}">${productEscapeHtml(s.name)}</option>`).join('');

                let newRow = `<tr class="variant-row">
                    <td><select class="form-select form-select-sm" name="new_variants[${variantCounter}][color_id]">${colorOptions}</select></td>
                    <td><select class="form-select form-select-sm" name="new_variants[${variantCounter}][size_id]">${sizeOptions}</select></td>
                    <td><input type="text" class="form-control form-control-sm" name="new_variants[${variantCounter}][sku]" placeholder="SKU"></td>
                    <td><input type="number" step="0.01" class="form-control form-control-sm" name="new_variants[${variantCounter}][price]" placeholder="Price"></td>
                    <td><input type="number" step="0.01" class="form-control form-control-sm" name="new_variants[${variantCounter}][compare_price]" placeholder="Compare price"></td>
                    <td><input type="number" step="0.01" class="form-control form-control-sm" name="new_variants[${variantCounter}][wholesale_price]" placeholder="Wholesale"></td>
                    <td><input type="number" class="form-control form-control-sm" name="new_variants[${variantCounter}][stock_quantity]" placeholder="Stock"></td>
                    <td><input type="file" class="form-control form-control-sm" name="new_variants[${variantCounter}][image]" accept="image/*"><div class="variant-image-preview mt-1"></div></td>
                    <td><input type="text" class="form-control form-control-sm" name="new_variants[${variantCounter}][image_alt]" placeholder="Alt text"></td>
                    <td><button type="button" class="btn btn-sm btn-danger remove-variant"><i class="ti ti-trash"></i></button></td>
                </tr>`;
                $('#variants-tbody').append(newRow);
                variantCounter++;
            });

            $(document).on('click', '.remove-variant', function() {
                $(this).closest('tr').remove();
            });

            $(document).on('click', '.remove-existing-variant', function() {
                let variantId = $(this).data('id');
                $(this).closest('tr').append(
                    `<input type="hidden" name="remove_variants[]" value="${variantId}">`);
                $(this).closest('tr').hide();
            });

            let tierCounter = editorConfig.tierCounter;
            $('#add-tier').click(function() {
                let newRow = `<tr class="tier-row">
                    <td><input type="number" class="form-control form-control-sm" name="new_tiers[${tierCounter}][min_quantity]" placeholder="Min"></td>
                    <td><input type="number" class="form-control form-control-sm" name="new_tiers[${tierCounter}][max_quantity]" placeholder="Max"></td>
                    <td><input type="number" step="0.01" class="form-control form-control-sm" name="new_tiers[${tierCounter}][price]" placeholder="Price"></td>
                    <td><button type="button" class="btn btn-sm btn-danger remove-tier"><i class="ti ti-trash"></i></button></td>
                </tr>`;
                $('#tiers-tbody').append(newRow);
                tierCounter++;
            });

            $(document).on('click', '.remove-tier', function() {
                $(this).closest('tr').remove();
            });

            $(document).on('click', '.remove-existing-tier', function() {
                let tierId = $(this).data('id');
                $(this).closest('tr').append(
                    `<input type="hidden" name="remove_tiers[]" value="${tierId}">`);
                $(this).closest('tr').hide();
            });

            let videoCount = editorConfig.videoCount;
            $('#add-video').click(function() {
                let newRow = `<div class="video-row row mb-2">
                    <div class="col-md-5"><input type="url" class="form-control" name="new_videos[${videoCount}][url]" placeholder="Video URL"></div>
                    <div class="col-md-5"><input type="text" class="form-control" name="new_videos[${videoCount}][title]" placeholder="Title"></div>
                    <div class="col-md-2"><button type="button" class="btn btn-danger remove-video"><i class="ti ti-trash"></i></button></div>
                </div>`;
                $('#videos-container').append(newRow);
                videoCount++;
            });

            $(document).on('click', '.remove-video', function() {
                $(this).closest('.video-row').remove();
            });

            $(document).on('click', '.remove-existing-video', function() {
                let videoId = $(this).data('id');
                $(this).closest('.video-row').append(
                    `<input type="hidden" name="remove_videos[]" value="${videoId}">`);
                $(this).closest('.video-row').hide();
            });

            let imageCounter = 0;
            let imageFiles = [];

            $('#images_input').on('change', function(e) {
                const files = Array.from(e.target.files);
                files.forEach((file) => {
                    if (file.type.startsWith('image/')) {
                        imageFiles.push(file);
                        const reader = new FileReader();
                        const currentIndex = imageCounter;
                        reader.onload = function(ev) {
                            const previewHtml = `<div class="col-md-3 new-image-item" data-index="${currentIndex}">
                                <div class="border rounded p-2 text-center">
                                    <img src="${ev.target.result}" class="img-fluid rounded mb-2" style="height: 120px; object-fit: cover;">
                                    <div class="form-check">
                                        <input type="radio" name="new_main_image_index" value="${currentIndex}" class="form-check-input new-main-image-radio">
                                        <label class="form-check-label small">Main Image</label>
                                    </div>
                                    <input type="text" name="new_images_alt[${currentIndex}]" class="form-control form-control-sm mt-2" placeholder="Alt text">
                                    <button type="button" class="btn btn-sm btn-danger mt-2 remove-new-image" data-index="${currentIndex}">Remove</button>
                                </div>
                            </div>`;
                            $('#images-preview-container').append(previewHtml);
                        };
                        reader.readAsDataURL(file);
                        imageCounter++;
                    }
                });
                $(this).val('');
            });

            $(document).on('click', '.remove-existing-image', function() {
                let id = $(this).data('id');
                $(this).closest('.existing-image-item').append(
                    `<input type="hidden" name="remove_images[]" value="${id}">`);
                $(this).closest('.existing-image-item').hide();
            });

            $(document).on('click', '.remove-new-image', function() {
                let index = $(this).data('index');
                $(this).closest('.new-image-item').remove();
                imageFiles[index] = null;
            });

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
            });

            $('#name').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                if (slug) $('#slug-preview').text(slug);
                updateSEOPreview();
            });

            function updateSEOPreview() {
                let title = $('#meta_title').val() || $('#name').val() || 'Product Name';
                let desc = $('#meta_description').val() || $('#short_description').val() || $('#description')
                    .val() || 'Product description';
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
            });

            $('#meta_description').on('keyup', function() {
                let len = $(this).val().length;
                $('#metaDescCount').text(len + '/160 characters');
                if (len > 160) $('#metaDescCount').addClass('text-danger');
                else $('#metaDescCount').removeClass('text-danger');
                updateSEOPreview();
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
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Updating...');
                btn.prop('disabled', true);

                let formData = new FormData(this);
            // Rebuild manually managed uploads without duplicate fields or empty file entries.
            for (const key of Array.from(formData.keys())) {
                if (/^(?:new_)?images(?:_alt|_is_main)?(?:\[|$)/.test(key)) formData.delete(key);
            }

                imageFiles.forEach((file, index) => {
                    if (file) {
                        formData.append(`images[]`, file);
                        let altText = $(`input[name="new_images_alt[${index}]"]`).val();
                        formData.append(`images_alt[]`, altText || '');
                        let isMain = $(`.new-main-image-radio[value="${index}"]`).is(':checked');
                        formData.append(`new_images_is_main[]`, isMain ? '1' : '0');
                    }
                });

                let commaTags = $('#tags_input').val().trim();
                if (commaTags) {
                    let newTags = commaTags.split(',').map(tag => tag.trim()).filter(tag => tag !== '');
                    newTags.forEach(tag => formData.append('new_tags[]', tag));
                }

                let selectedTagIds = $('#tags_select').val() || [];
                selectedTagIds.forEach(id => formData.append('tags[]', id));

                $.ajax({
                    url: editorConfig.saveUrl,
                    type: 'POST',
                    data: formData,
                    dataType: "json",
                    processData: false,
                    contentType: false,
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
                            $.each(errors, function(field, msgs) {
                                if (field === 'tags' || field === 'tags_select' ||
                                    field === 'tags_select[]') {
                                    $('#tags_select').addClass('is-invalid');
                                    $('#tags-error').text(msgs[0]);
                                } else {
                                    let $field = $(`[name="${field}"]`);
                                    if ($field.length) {
                                        $field.addClass('is-invalid');
                                        let cleanField = field.replace(/[\[\]]/g, '');
                                        $(`#${cleanField}-error`).text(msgs[0]);
                                    }
                                }
                            });
                            $('html, body').animate({
                                scrollTop: $('.is-invalid:first').offset().top - 100
                            }, 500);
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
    