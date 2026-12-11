const phase1Data = document.getElementById("phase1-ef871f6b9c51").dataset;

        $(document).ready(function() {
            let formSubmitting = false;

            // Hex code validation function - FIXED
            function isValidHexCode(code) {
                if (!code) return false;
                var hexPattern = /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/;
                return hexPattern.test(code);
            }

            // Auto-generate slug preview
            $('#name').on('keyup', function() {
                var slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                $('#slug-preview').text(slug || 'color-slug');
                updateSEOPreview();
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#name-error').text('');
            });

            // Color preview
            $('#code').on('input', function() {
                var code = $(this).val();
                if (isValidHexCode(code)) {
                    $('#colorPreview').css('background-color', code);
                    $(this).removeClass('is-invalid');
                    $('#code-error').text('');
                } else {
                    $('#colorPreview').css('background-color', '#000000');
                }
            });

            // Update SEO preview
            function updateSEOPreview() {
                var title = $('#meta_title').val() || $('#name').val() || 'Color Name';
                var desc = $('#meta_description').val() || $('#description').val() ||
                    'Color description will appear here...';
                var slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    'color-slug';

                $('#seo-preview-title').text(title.substring(0, 70));
                $('#seo-preview-url').text((phase1Data.v0 + '/color/') + slug);
                $('#seo-preview-desc').text(desc.substring(0, 160));
            }

            // Update social preview
            function updateSocialPreview() {
                var title = $('#og_title').val() || $('#meta_title').val() || $('#name').val() || 'Color Name';
                var desc = $('#og_description').val() || $('#meta_description').val() || $('#description').val() ||
                    'Color description...';
                var slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    'color-slug';

                $('#social-preview-title').text(title.substring(0, 60));
                $('#social-preview-desc').text(desc.substring(0, 200));
                $('#social-preview-url').text((phase1Data.v1 + '/color/') + slug);
            }

            // Character counters
            $('#meta_title').on('keyup', function() {
                var length = $(this).val().length;
                $('#metaTitleCount').text(length + '/70 characters');
                if (length > 70) {
                    $('#metaTitleCount').addClass('text-danger');
                } else {
                    $('#metaTitleCount').removeClass('text-danger');
                }
                updateSEOPreview();
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#meta_title-error').text('');
            });

            $('#meta_description').on('keyup', function() {
                var length = $(this).val().length;
                $('#metaDescCount').text(length + '/160 characters');
                if (length > 160) {
                    $('#metaDescCount').addClass('text-danger');
                } else {
                    $('#metaDescCount').removeClass('text-danger');
                }
                updateSEOPreview();
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#meta_description-error').text('');
            });

            $('#og_title, #og_description').on('keyup', function() {
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#' + $(this).attr('name') + '-error').text('');
            });

            // Image preview
            $('#image').on('change', function(event) {
                var file = event.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'Image size should be less than 2MB.',
                            confirmButtonColor: '#d33'
                        });
                        $(this).val('');
                        $('#imagePreview').html(
                            '<div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 150px;"><i class="ti ti-cloud-upload fs-1 text-muted"></i></div>'
                            );
                        return;
                    }
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $('#imagePreview').html('<img src="' + e.target.result +
                            '" class="img-fluid rounded" style="max-height: 150px;"><div class="small text-muted mt-1">' +
                            (file.size / 1024).toFixed(2) + ' KB</div>');
                    };
                    reader.readAsDataURL(file);
                }
            });

            // OG Image preview
            $('#og_image').on('change', function(event) {
                var file = event.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'OG Image size should be less than 2MB.',
                            confirmButtonColor: '#d33'
                        });
                        $(this).val('');
                        $('#ogImagePreview').html('');
                        return;
                    }
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $('#ogImagePreview').html('<img src="' + e.target.result +
                            '" class="img-fluid rounded border" style="max-height: 100px;"><div class="small text-muted mt-1">' +
                            (file.size / 1024).toFixed(2) + ' KB</div>');
                        $('#socialImagePreview').html('<img src="' + e.target.result +
                            '" style="width: 120px; height: 63px; object-fit: cover;">');
                    };
                    reader.readAsDataURL(file);
                }
            });

            // Remove error on input
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
                $('#' + $(this).attr('name') + '-error').text('');
            });

            // Form submission
            $('#colorForm').on('submit', function(e) {
                e.preventDefault();

                if (formSubmitting) return false;

                var isValid = true;
                var nameValue = $('#name').val().trim();
                var codeValue = $('#code').val().trim();

                if (!nameValue) {
                    $('#name').addClass('is-invalid');
                    $('#name-error').text('Color name is required');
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

                if (!isValid) {
                    $('html, body').animate({
                        scrollTop: $('.is-invalid:first').offset().top - 100
                    }, 500);
                    return false;
                }

                formSubmitting = true;
                var btn = $('#submitBtn');
                var originalText = btn.html();
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...');
                btn.prop('disabled', true);

                var formData = new FormData(this);

                $.ajax({
                    url: (phase1Data.v2),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': (phase1Data.v3)
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(function() {
                                window.location.href =
                                    (phase1Data.v4);
                            });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            var errors = xhr.responseJSON.errors;
                            $.each(errors, function(field, messages) {
                                $('#' + field).addClass('is-invalid');
                                $('#' + field + '-error').text(messages[0]);
                            });
                            $('html, body').animate({
                                scrollTop: $('.is-invalid:first').offset().top - 100
                            }, 500);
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

            // Initial previews
            updateSEOPreview();
            updateSocialPreview();
        });
    