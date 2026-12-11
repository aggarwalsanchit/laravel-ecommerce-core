const phase1Data = document.getElementById("phase1-4b5fc5232e8d").dataset;

$(document).ready(function() {
    let formSubmitting = false;
    let rowCounter = 1;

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

    // Show/hide values section based on type
    $('#type').on('change', function() {
        let type = $(this).val();
        if (type === 'select' || type === 'multiselect' || type === 'radio') {
            $('#values-section').show();
        } else {
            $('#values-section').hide();
        }
        updatePreview();
    });

    // Add value row
    $('#add-value').on('click', function() {
        let newRow = `
            <tr class="value-row">
                <td><input type="text" class="form-control form-control-sm" name="default_values[]" placeholder="e.g., red"></td>
                <td><input type="text" class="form-control form-control-sm" name="default_labels[]" placeholder="Display label"></td>
                <td><input type="color" class="form-control form-control-sm" name="default_colors[]" style="height: 38px;"></td>
                <td><input type="number" step="0.01" class="form-control form-control-sm" name="default_price_adjustments[]" placeholder="0.00"></td>
                <td><input type="number" step="0.01" class="form-control form-control-sm" name="default_weight_adjustments[]" placeholder="0.00"></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger remove-value">
                        <i class="ti ti-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#values-tbody').append(newRow);
        rowCounter++;
        $('.remove-value').prop('disabled', false);
        updatePreview();
    });

    // Remove value row
    $(document).on('click', '.remove-value', function() {
        if ($('.value-row').length > 1) {
            $(this).closest('tr').remove();
        }
        updatePreview();
    });

    // Live preview
    $('#name, #type, #category_ids, #is_required, #is_filterable').on('input change', function() {
        updatePreview();
    });

    function updatePreview() {
        let name = $('#name').val().trim();
        let type = $('#type').val();
        let typeText = $('#type option:selected').text();
        
        // Get selected categories
        let selectedCategories = [];
        if (choicesInstance) {
            selectedCategories = choicesInstance.getValue(true);
        }
        
        // Get values count
        let valuesCount = $('.value-row').length;
        let hasValues = valuesCount > 0 && $('#type').val() && (type === 'select' || type === 'multiselect' || type === 'radio');
        
        if (name) {
            $('#previewName').text(name);
        } else {
            $('#previewName').text('Attribute Name');
        }
        
        $('#previewType').html(`Type: ${typeText || '—'}`);
        $('#previewCategories').html(`Categories: ${selectedCategories.length > 0 ? selectedCategories.length + ' selected' : '—'}`);
        
        if (hasValues && valuesCount > 0) {
            $('#previewValues').html(`Values: ${valuesCount} option(s) added`).removeClass('text-muted').addClass('text-success');
        } else {
            $('#previewValues').html('Values: —').removeClass('text-success').addClass('text-muted');
        }
    }

    // Remove error on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });

    // Form submission with button disable
    $('#attributeRequestForm').on('submit', function(e) {
        e.preventDefault();
        
        if (formSubmitting) return false;
        
        let isValid = true;
        let nameValue = $('#name').val().trim();
        let typeValue = $('#type').val();
        let reasonValue = $('#reason').val().trim();
        
        // Get selected categories
        let selectedCategories = [];
        if (choicesInstance) {
            selectedCategories = choicesInstance.getValue(true);
        }

        if (!nameValue) {
            $('#name').addClass('is-invalid');
            isValid = false;
        }

        if (!typeValue) {
            $('#type').addClass('is-invalid');
            isValid = false;
        }

        if (!selectedCategories || selectedCategories.length === 0) {
            $('#category_ids').addClass('is-invalid');
            $('#category_ids-error').text('Please select at least one category');
            isValid = false;
        }

        if (!reasonValue) {
            $('#reason').addClass('is-invalid');
            isValid = false;
        }

        if (!isValid) {
            $('html, body').animate({
                scrollTop: $('.is-invalid:first').offset().top - 100
            }, 500);
            return false;
        }
        
        formSubmitting = true;
        let btn = $('#submitBtn');
        let originalText = btn.html();
        
        btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Submitting...');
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
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': (phase1Data.v0)
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Request Submitted!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = (phase1Data.v1);
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message,
                        confirmButtonColor: '#d33'
                    }).then(() => {
                        btn.html(originalText);
                        btn.prop('disabled', false);
                        formSubmitting = false;
                    });
                }
            },
            error: function(xhr) {
                let errorMsg = 'Something went wrong. Please try again.';
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    let errors = xhr.responseJSON.errors;
                    let firstError = Object.values(errors)[0];
                    errorMsg = Array.isArray(firstError) ? firstError[0] : firstError;
                    
                    $.each(errors, function(field, messages) {
                        if (field === 'category_ids') {
                            $('#category_ids').addClass('is-invalid');
                            $('#category_ids-error').text(messages[0]);
                        } else {
                            $('#' + field).addClass('is-invalid');
                        }
                    });
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: errorMsg,
                    confirmButtonColor: '#d33'
                }).then(() => {
                    btn.html(originalText);
                    btn.prop('disabled', false);
                    formSubmitting = false;
                });
            }
        });
    });

    // Initial preview and values section visibility
    if ($('#type').val() === 'select' || $('#type').val() === 'multiselect' || $('#type').val() === 'radio') {
        $('#values-section').show();
    }
    updatePreview();
});
