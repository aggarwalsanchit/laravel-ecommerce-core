const phase1Data = document.getElementById("phase1-684b1c3df7c5").dataset;

        $(document).ready(function() {
            let formSubmitting = false;

            // Remove error on input
            $('#permissions').on('input', function() {
                $(this).removeClass('is-invalid');
                $('#permissions-error').text('');
            });

            // Preview converted permissions
            $('#permissions').on('keyup', function() {
                let value = $(this).val();
                let permissions = value.split(',').map(p => p.trim()).filter(p => p);
                let converted = permissions.map(p => p.replace(/\s+/g, '_').toLowerCase());

                if (converted.length > 0) {
                    let previewHtml = '<div class="mt-2 p-2 bg-light rounded">';
                    previewHtml += '<strong>Preview (will be saved as):</strong><br>';
                    previewHtml += converted.map(p => '<span class="badge bg-primary me-1 mb-1">' + p +
                        '</span>').join('');
                    previewHtml += '</div>';

                    if ($('#preview').length) {
                        $('#preview').html(previewHtml);
                    } else {
                        $(this).after('<div id="preview" class="mt-2">' + previewHtml + '</div>');
                    }
                } else {
                    $('#preview').remove();
                }
            });

            // Form submission
            $('#permissionForm').on('submit', function(e) {
                e.preventDefault();

                if (formSubmitting) return false;

                let isValid = true;
                let permissionsInput = $('#permissions').val().trim();

                if (!permissionsInput) {
                    $('#permissions').addClass('is-invalid');
                    $('#permissions-error').text('Please enter at least one permission');
                    isValid = false;
                }

                if (!isValid) return false;

                formSubmitting = true;
                let btn = $('#submitBtn');
                let originalText = btn.html();
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...');
                btn.prop('disabled', true);

                $.ajax({
                    url: (phase1Data.v0),
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                html: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href =
                                    (phase1Data.v1);
                            });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            if (errors.permissions) {
                                $('#permissions').addClass('is-invalid');
                                $('#permissions-error').text(errors.permissions[0]);
                            }
                            if (errors.existing) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Existing Permissions',
                                    html: errors.existing[0],
                                    confirmButtonColor: '#d33'
                                });
                            }
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message ||
                                    'Something went wrong. Please try again.',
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
        });
    