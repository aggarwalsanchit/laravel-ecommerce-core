const phase1Data = document.getElementById("phase1-9254caa94550").dataset;

$(document).ready(function() {
    let formSubmitting = false;

    // Hex code validation function
    function isValidHexCode(code) {
        return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(code);
    }

    // Live preview
    $('#name, #code').on('input change', function() {
        updatePreview();
    });

    // Color preview on hex code change
    $('#code').on('input', function() {
        let code = $(this).val();
        if (isValidHexCode(code)) {
            $('#colorPreview').css('background-color', code);
            $('#previewColor').css('background-color', code);
            $(this).removeClass('is-invalid');
        } else {
            $('#colorPreview').css('background-color', '#000000');
            $('#previewColor').css('background-color', '#000000');
        }
        updatePreview();
    });

    function updatePreview() {
        let name = $('#name').val().trim();
        let code = $('#code').val().trim();
        
        if (name) {
            $('#previewName').text(name);
        } else {
            $('#previewName').text('Color Name');
        }
        
        if (code && isValidHexCode(code)) {
            $('#previewCode').text(code.toUpperCase());
        } else {
            $('#previewCode').text('#000000');
        }
    }

    // Remove error on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });

    // Form submission with button disable
    $('#colorRequestForm').on('submit', function(e) {
        e.preventDefault();
        
        if (formSubmitting) return false;
        
        let isValid = true;
        let nameValue = $('#name').val().trim();
        let codeValue = $('#code').val().trim();
        let reasonValue = $('#reason').val().trim();

        if (!nameValue) {
            $('#name').addClass('is-invalid');
            isValid = false;
        }

        if (!codeValue) {
            $('#code').addClass('is-invalid');
            $('#code-error').text('Hex code is required');
            isValid = false;
        } else if (!isValidHexCode(codeValue)) {
            $('#code').addClass('is-invalid');
            $('#code-error').text('Please enter a valid hex code (e.g., #FF0000)');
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
        
        // Disable button and show loading state
        btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Submitting...');
        btn.prop('disabled', true);
        
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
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
                    
                    // Display validation errors on fields
                    $.each(errors, function(field, messages) {
                        $('#' + field).addClass('is-invalid');
                        if (field === 'code') {
                            $('#code-error').text(messages[0]);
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

    // Initial preview
    updatePreview();
});
