const phase1Data = document.getElementById("phase1-3018ee6e7e7b").dataset;

$(document).ready(function() {
    let formSubmitting = false;

    // Show/hide color code section based on selected attribute type
    $('#attribute_id').on('change', function() {
        let attributeId = $(this).val();
        if (attributeId) {
            $.ajax({
                url: (phase1Data.v0 + '/') + attributeId,
                type: 'GET',
                success: function(response) {
                    if (response.attribute && response.attribute.type === 'color') {
                        $('#color-code-section').show();
                    } else {
                        $('#color-code-section').hide();
                    }
                    updatePreview();
                },
                error: function() {
                    $('#color-code-section').hide();
                    updatePreview();
                }
            });
        } else {
            $('#color-code-section').hide();
            updatePreview();
        }
    });

    // Live preview
    $('#value, #label, #attribute_id, #color_code').on('input change', function() {
        updatePreview();
    });

    function updatePreview() {
        let value = $('#value').val().trim();
        let label = $('#label').val().trim();
        let attributeName = $('#attribute_id option:selected').text();
        let colorCode = $('#color_code').val();
        let isColorAttribute = $('#color-code-section').is(':visible');
        
        if (label) {
            $('#previewLabel').text(label);
        } else if (value) {
            $('#previewLabel').text(value);
        } else {
            $('#previewLabel').text('Value Label');
        }
        
        $('#previewValue').text(value || 'value-slug');
        $('#previewAttribute').text('Attribute: ' + (attributeName || '—'));
        
        if (isColorAttribute && colorCode) {
            $('#previewColor').css('background-color', colorCode).show();
        } else {
            $('#previewColor').hide();
        }
    }

    // Color preview
    $('#color_code').on('input', function() {
        let color = $(this).val();
        $('#colorPreview').css('background-color', color);
        updatePreview();
    });

    // Remove error on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });

    // Form submission with button disable
    $('#valueRequestForm').on('submit', function(e) {
        e.preventDefault();
        
        if (formSubmitting) return false;
        
        let isValid = true;
        let attributeId = $('#attribute_id').val();
        let valueValue = $('#value').val().trim();
        let reasonValue = $('#reason').val().trim();

        if (!attributeId) {
            $('#attribute_id').addClass('is-invalid');
            isValid = false;
        }

        if (!valueValue) {
            $('#value').addClass('is-invalid');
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
        
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            headers: {
                'X-CSRF-TOKEN': (phase1Data.v1)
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
                        window.location.href = (phase1Data.v2);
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
                        $('#' + field).addClass('is-invalid');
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

    updatePreview();
});
