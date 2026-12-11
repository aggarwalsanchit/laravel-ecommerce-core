const __panelU4_bed3ecb19e16 = Array.from({length:4}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            // Initialize Choices for multiselects
            if (typeof Choices !== 'undefined') {
                new Choices('#productsSelect', {
                    removeItemButton: true,
                    searchEnabled: true
                });
                new Choices('#categoriesSelect', {
                    removeItemButton: true,
                    searchEnabled: true
                });
                new Choices('#subcategoriesSelect', {
                    removeItemButton: true,
                    searchEnabled: true
                });
                new Choices('#colorsSelect', {
                    removeItemButton: true,
                    searchEnabled: true
                });
                new Choices('#sizesSelect', {
                    removeItemButton: true,
                    searchEnabled: true
                });
                new Choices('#userGroupsSelect', {
                    removeItemButton: true,
                    searchEnabled: true
                });
            }

            let attributeValuesChoices = null;

            // Show/hide discount type fields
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
            });

            // Show/hide target sections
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
            });

            // Load attribute values dynamically when attribute is selected
            $('#attributeSelect').on('change', function() {
                let attributeId = $(this).val();
                let $valuesSelect = $('#attributeValuesSelect');

                if (!attributeId) {
                    $valuesSelect.prop('disabled', true).html('<option>First select an attribute</option>');
                    if (attributeValuesChoices) attributeValuesChoices.destroy();
                    return;
                }

                // Fixed URL - using the correct route with parameter
                $.ajax({
                    url: (String(__panelU4_bed3ecb19e16[0] ?? '')).replace(
                        ':attributeId', attributeId),
                    type: 'GET',
                    success: function(values) {
                        $valuesSelect.prop('disabled', false).empty();

                        if (values.length === 0) {
                            $valuesSelect.html(
                                '<option>No values found for this attribute</option>');
                        } else {
                            $.each(values, function(index, value) {
                                $valuesSelect.append('<option value="' + value.id +
                                    '">' + value.value + '</option>');
                            });
                        }

                        // Reinitialize Choices
                        if (attributeValuesChoices) attributeValuesChoices.destroy();
                        attributeValuesChoices = new Choices($valuesSelect[0], {
                            removeItemButton: true,
                            searchEnabled: true
                        });

                        // Set selected values for edit
                        let selectedValues = __panelU4_bed3ecb19e16[1];
                        if (selectedValues && selectedValues.length > 0) {
                            attributeValuesChoices.setValue(selectedValues);
                        }
                    },
                    error: function(xhr) {
                        console.error('Error loading attribute values:', xhr);
                        $valuesSelect.prop('disabled', false).html(
                            '<option>Error loading values</option>');
                    }
                });
            });

            // Form submission
            $('#discountForm').on('submit', function(e) {
                e.preventDefault();
                let btn = $('#submitBtn');
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Updating...').prop(
                    'disabled', true);

                let formData = new FormData(this);
                formData.append('_method', 'PUT');

                $.ajax({
                    url: (String(__panelU4_bed3ecb19e16[2] ?? '')),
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
                                    (String(__panelU4_bed3ecb19e16[3] ?? '')));
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            let errorMsg = '';
                            $.each(errors, function(field, messages) {
                                errorMsg += messages[0] + '\n';
                            });
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error!',
                                text: errorMsg
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message ||
                                    'Something went wrong.'
                            });
                        }
                        btn.html('Update Discount').prop('disabled', false);
                    }
                });
            });
        });
    