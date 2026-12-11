const __panelU4_b597ba1e9004 = Array.from({length:2}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            let attributeValuesChoices = null;

            // Initialize Choices
            function initChoices() {
                if (typeof Choices !== 'undefined') {
                    new Choices('#productsSelect', {
                        removeItemButton: true,
                        searchEnabled: true,
                        duplicateItemsAllowed: false
                    });
                    new Choices('#categoriesSelect', {
                        removeItemButton: true,
                        searchEnabled: true,
                        duplicateItemsAllowed: false
                    });
                    new Choices('#subcategoriesSelect', {
                        removeItemButton: true,
                        searchEnabled: true,
                        duplicateItemsAllowed: false
                    });
                    new Choices('#colorsSelect', {
                        removeItemButton: true,
                        searchEnabled: true,
                        duplicateItemsAllowed: false
                    });
                    new Choices('#sizesSelect', {
                        removeItemButton: true,
                        searchEnabled: true,
                        duplicateItemsAllowed: false
                    });
                    new Choices('#userGroupsSelect', {
                        removeItemButton: true,
                        searchEnabled: true,
                        duplicateItemsAllowed: false
                    });
                }
            }
            initChoices();

            // Discount Type Change
            $('#discountType').on('change', function() {
                let type = $(this).val();
                $('#discountValueDiv, #buyXGetYDiv, #freeShippingDiv').hide();
                if (type === 'percentage' || type === 'fixed_amount') {
                    $('#discountValueDiv').show();
                    $('#discountValueLabel').text(type === 'percentage' ? 'Percentage (%)' :
                        'Fixed Amount ($)');
                } else if (type === 'buy_x_get_y') {
                    $('#buyXGetYDiv').show();
                } else if (type === 'free_shipping') {
                    $('#freeShippingDiv').show();
                }
            }).trigger('change');

            // Target Type Change
            $('#targetType').on('change', function() {
                let target = $(this).val();
                $('[id$="Target"]').hide();
                $('[id$="Target"] select[name="target_ids[]"]').prop('disabled',true);
                if (target === 'products') $('#productsTarget').show();
                else if (target === 'brands') $('#brandsTarget').show();
                else if (target === 'categories') $('#categoriesTarget').show();
                else if (target === 'subcategories') $('#subcategoriesTarget').show();
                else if (target === 'colors') $('#colorsTarget').show();
                else if (target === 'sizes') $('#sizesTarget').show();
                else if (target === 'custom_attributes') $('#customAttributesTarget').show();
                else if (target === 'user_groups') $('#userGroupsTarget').show();
                else if (target === 'holiday_special') $('#holidaySpecialTarget').show();
                else if (target === 'clearance') $('#clearanceTarget').show();
                $('[id$="Target"]:visible select[name="target_ids[]"]').prop('disabled',false);
            }).trigger('change');

            // Load Attribute Values
            $('#attributeSelect').on('change', function() {
                let attributeId = $(this).val();
                let $valuesSelect = $('#attributeValuesSelect');

                if (!attributeId) {
                    $valuesSelect.prop('disabled', true).html('<option>Select attribute first</option>');
                    if (attributeValuesChoices) attributeValuesChoices.destroy();
                    return;
                }

                $.ajax({
                    url: '/admin/discounts/attribute-values/' + attributeId,
                    type: 'GET',
                    success: function(values) {
                        $valuesSelect.prop('disabled', false).empty();
                        if (values.length === 0) {
                            $valuesSelect.html('<option>No values found</option>');
                        } else {
                            $.each(values, function(index, value) {
                                $valuesSelect.append('<option value="' + value.id +
                                    '">' + value.value + '</option>');
                            });
                        }
                        if (attributeValuesChoices) attributeValuesChoices.destroy();
                        attributeValuesChoices = new Choices($valuesSelect[0], {
                            removeItemButton: true,
                            searchEnabled: true,
                            duplicateItemsAllowed: false
                        });
                    }
                });
            });

            // Form Submit
            $('#discountForm').on('submit', function(e) {
                e.preventDefault();
                let btn = $('#submitBtn');
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...').prop(
                    'disabled', true);

                let formData = new FormData(this);

                // Clean duplicates
                ['target_ids', 'attribute_value_ids', 'user_groups'].forEach(field => {
                    if (formData.has(field)) {
                        let values = formData.getAll(field).filter(v => v !== '' && v !== null);
                        let unique = [...new Set(values)];
                        formData.delete(field);
                        unique.forEach(v => formData.append(field + '[]', v));
                    }
                });

                // Handle custom attributes
                if (formData.get('target_type') === 'custom_attributes') {
                    formData.delete('target_ids');
                } else {
                    formData.delete('attribute_id');
                    formData.delete('attribute_value_ids');
                }

                $.ajax({
                    url: (String(__panelU4_b597ba1e9004[0] ?? '')),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                })
                                .then(() => window.location.href =
                                    (String(__panelU4_b597ba1e9004[1] ?? '')));
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = xhr.responseJSON?.message || 'Something went wrong.';
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            errorMsg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: errorMsg
                        });
                        btn.html('Create Discount').prop('disabled', false);
                    }
                });
            });
        });
    