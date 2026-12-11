const phase1Data = document.getElementById("phase1-8ec4fb26858d").dataset;

$(document).ready(function() {
    let formSubmitting = false;

    // Live preview
    $('#name, #parent_id').on('input change', function() {
        updatePreview();
    });

    function updatePreview() {
        let name = $('#name').val().trim();
        let parentId = $('#parent_id').val();
        let parentName = $('#parent_id option:selected').text();
        
        if (name) {
            $('#previewName').text(name);
        } else {
            $('#previewName').text('Category Name');
        }
        
        if (parentId && parentName !== '-- No Parent (Top Level Category) --') {
            $('#previewPath').text(parentName + ' > ' + (name || 'Subcategory'));
        } else {
            $('#previewPath').text(name || 'Main Category');
        }
    }

    // Remove error on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });

    // Form submission with button disable
    $('#categoryRequestForm').on('submit', function(e) {
        e.preventDefault();
        
        if (formSubmitting) return false;
        
        let isValid = true;
        let nameValue = $('#name').val().trim();
        let reasonValue = $('#reason').val().trim();

        if (!nameValue) {
            $('#name').addClass('is-invalid');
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
