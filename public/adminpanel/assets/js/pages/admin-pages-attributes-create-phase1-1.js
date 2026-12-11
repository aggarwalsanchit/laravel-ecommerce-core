const phase1Data = document.getElementById("phase1-eb55fedb4950").dataset;

$(document).ready(function() {
    // Initialize Select2
    $('.select2-single').select2({ theme: 'bootstrap-5', placeholder: 'Select option', allowClear: true, width: '100%' });
    
    // Initialize Choices.js for categories
    const categoriesSelect = document.getElementById('category_ids');
    let choicesInstance = null;
    if (categoriesSelect) {
        choicesInstance = new Choices(categoriesSelect, {
            removeItemButton: true,
            removeItems: true,
            duplicateItemsAllowed: false,
            placeholder: true,
            placeholderValue: 'Select categories for this attribute',
            searchEnabled: true,
            searchChoices: true,
            searchResultLimit: 10,
            shouldSort: true,
            itemSelectText: '',
            noChoicesText: 'No categories available',
            noResultsText: 'No categories found',
        });
    }

    let formSubmitting = false;
    let rowCounter = 1;

    // Auto-generate slug preview
    $('#name').on('keyup', function() {
        let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        $('#slug-preview').text(slug || 'attribute-slug');
        updateSEOPreview();
        $(this).removeClass('is-invalid');
        $('#name-error').text('');
    });

    // Update validation summary based on field type
    $('#type, #is_required, #min_value, #max_value, #max_length, #regex_pattern').on('change keyup', function() {
        updateValidationSummary();
    });

    function updateValidationSummary() {
        let type = $('#type').val();
        let isRequired = $('#is_required').is(':checked');
        let minVal = $('#min_value').val();
        let maxVal = $('#max_value').val();
        let maxLen = $('#max_length').val();
        let regex = $('#regex_pattern').val();
        
        $('#summary-required').text(isRequired ? 'Yes' : 'No');
        
        if (minVal && maxVal) $('#summary-minmax').text(`${minVal} - ${maxVal}`);
        else if (minVal) $('#summary-minmax').text(`Min: ${minVal}`);
        else if (maxVal) $('#summary-minmax').text(`Max: ${maxVal}`);
        else $('#summary-minmax').text('Not set');
        
        $('#summary-maxlength').text(maxLen ? `${maxLen} characters` : 'Not set');
        $('#summary-regex').text(regex ? regex : 'Not set');
        
        // Show/hide values tab based on type
        if (['select', 'multiselect', 'radio'].includes(type)) {
            $('#values-tab').show();
        } else {
            $('#values-tab').hide();
            if ($('#values-tab').hasClass('active')) {
                $('#basic-tab').tab('show');
            }
        }
    }

    // Add value row
    $('#add-value').on('click', function() {
        let newRow = `
            <tr class="value-row">
                <td><input type="text" class="form-control form-control-sm" name="default_values[]" placeholder="e.g., red"></td>
                <td><input type="text" class="form-control form-control-sm" name="default_labels[]" placeholder="Display label"></td>
                <td><input type="color" class="form-control form-control-sm" name="default_colors[]" style="height: 38px;"></td>
                <td><input type="number" step="0.01" class="form-control form-control-sm" name="default_price_adjustments[]" placeholder="0.00"></td>
                <td><input type="number" step="0.01" class="form-control form-control-sm" name="default_weight_adjustments[]" placeholder="0.00"></td>
                <td class="text-center"><input type="radio" name="default_selected" value="${rowCounter}" class="form-check-input default-radio"></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger remove-value">
                        <i class="ti ti-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#values-tbody').append(newRow);
        rowCounter++;
        
        // Enable remove buttons for all rows except first
        $('.remove-value').prop('disabled', false);
    });

    // Remove value row
    $(document).on('click', '.remove-value', function() {
        if ($('.value-row').length > 1) {
            $(this).closest('tr').remove();
        }
    });

    // Update SEO preview
    function updateSEOPreview() {
        let title = $('#meta_title').val() || $('#name').val() || 'Attribute Name';
        let desc = $('#meta_description').val() || $('#description').val() || 'Attribute description will appear here...';
        let slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'attribute-slug';
        $('#seo-preview-title').text(title.substring(0, 70));
        $('#seo-preview-url').text((phase1Data.v0 + '/attribute/') + slug);
        $('#seo-preview-desc').text(desc.substring(0, 160));
    }

    // Character counters
    $('#meta_title').on('keyup', function() {
        let length = $(this).val().length;
        $('#metaTitleCount').text(length + '/70 characters');
        if (length > 70) $('#metaTitleCount').addClass('text-danger');
        else $('#metaTitleCount').removeClass('text-danger');
        updateSEOPreview();
        $(this).removeClass('is-invalid');
        $('#meta_title-error').text('');
    });

    $('#meta_description').on('keyup', function() {
        let length = $(this).val().length;
        $('#metaDescCount').text(length + '/160 characters');
        if (length > 160) $('#metaDescCount').addClass('text-danger');
        else $('#metaDescCount').removeClass('text-danger');
        updateSEOPreview();
        $(this).removeClass('is-invalid');
        $('#meta_description-error').text('');
    });

    // Remove error on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
        $('#' + $(this).attr('name') + '-error').text('');
    });

    // Form submission
    $('#attributeForm').on('submit', function(e) {
        e.preventDefault();
        if (formSubmitting) return false;

        let isValid = true;
        let nameValue = $('#name').val().trim();
        let typeValue = $('#type').val();
        
        // Get selected categories from Choices.js
        let selectedCategories = [];
        if (choicesInstance) {
            selectedCategories = choicesInstance.getValue(true);
        }
        let selectElement = document.getElementById('category_ids');
        if (selectElement && (!selectedCategories || selectedCategories.length === 0)) {
            selectedCategories = Array.from(selectElement.selectedOptions).map(option => option.value);
        }

        if (!nameValue) {
            $('#name').addClass('is-invalid');
            $('#name-error').text('Attribute name is required');
            isValid = false;
        }

        if (!typeValue) {
            $('#type').addClass('is-invalid');
            $('#type-error').text('Please select a field type');
            isValid = false;
        }

        if (!selectedCategories || selectedCategories.length === 0) {
            $('#category_ids').addClass('is-invalid');
            $('#category_ids-error').text('Please select at least one category');
            isValid = false;
        } else {
            $('#category_ids').removeClass('is-invalid');
            $('#category_ids-error').text('');
        }

        if (!isValid) {
            $('html, body').animate({ scrollTop: $('.is-invalid:first').offset().top - 100 }, 500);
            return false;
        }

        formSubmitting = true;
        let btn = $('#submitBtn');
        let originalText = btn.html();
        btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...');
        btn.prop('disabled', true);

        let formData = new FormData(this);
        
        // Ensure category_ids are in FormData
        formData.delete('category_ids[]');
        if (selectedCategories && selectedCategories.length > 0) {
            selectedCategories.forEach(categoryId => {
                formData.append('category_ids[]', categoryId);
            });
        }

        $.ajax({
            url: (phase1Data.v1),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': (phase1Data.v2) },
            success: function(response) {
                if (response.success) {
                    Swal.fire({ icon: 'success', title: 'Success!', text: response.message, timer: 2000, showConfirmButton: false })
                        .then(() => { window.location.href = (phase1Data.v3); });
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function(field, messages) {
                        if (field === 'category_ids') {
                            $('#category_ids').addClass('is-invalid');
                            $('#category_ids-error').text(messages[0]);
                        } else {
                            $('#' + field).addClass('is-invalid');
                            $('#' + field + '-error').text(messages[0]);
                        }
                    });
                    $('html, body').animate({ scrollTop: $('.is-invalid:first').offset().top - 100 }, 500);
                } else {
                    Swal.fire({ icon: 'error', title: 'Error!', text: xhr.responseJSON?.message || 'Something went wrong.', confirmButtonColor: '#d33' });
                }
            },
            complete: function() {
                formSubmitting = false;
                btn.html(originalText);
                btn.prop('disabled', false);
            }
        });
    });

    updateValidationSummary();
    updateSEOPreview();
});
