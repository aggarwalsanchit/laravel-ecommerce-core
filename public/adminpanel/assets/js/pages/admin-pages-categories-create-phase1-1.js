const phase1Data = document.getElementById("phase1-22042a8ba4db").dataset;

        $(document).ready(function() {
            let formSubmitting = false;

            // Auto-generate slug preview
            $('#name').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                $('#slug-preview').text(slug || 'category-slug');
                updateSEOPreview();
                updateSocialPreview();

                // Remove error when typing
                $(this).removeClass('is-invalid');
                $('#name-error').text('');
            });

            // Update SEO preview
            function updateSEOPreview() {
                let title = $('#meta_title').val() || $('#name').val() || 'Category Name';
                let desc = $('#meta_description').val() || $('#short_description').val() || $('#description')
                .val() || 'Category description will appear here...';
                let slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    'category-name';

                $('#seo-preview-title').text(title.substring(0, 70));
                $('#seo-preview-url').text((phase1Data.v0 + '/category/') + slug);
                $('#seo-preview-desc').text(desc.substring(0, 160));
            }

            // Update social preview
            function updateSocialPreview() {
                let title = $('#og_title').val() || $('#meta_title').val() || $('#name').val() || 'Category Name';
                let desc = $('#og_description').val() || $('#meta_description').val() || $('#short_description')
                    .val() || 'Category description...';
                let slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    'category-name';

                $('#social-preview-title').text(title.substring(0, 60));
                $('#social-preview-desc').text(desc.substring(0, 200));
                $('#social-preview-url').text((phase1Data.v1 + '/category/') + slug);
            }

            // Character counters
            $('#short_description').on('keyup', function() {
                let length = $(this).val().length;
                $('#shortDescCount').text(length + '/500 characters');
                if (length > 500) {
                    $('#shortDescCount').addClass('text-danger');
                } else {
                    $('#shortDescCount').removeClass('text-danger');
                }
                updateSEOPreview();

                $(this).removeClass('is-invalid');
                $('#short_description-error').text('');
            });

            $('#meta_title').on('keyup', function() {
                let length = $(this).val().length;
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
                let length = $(this).val().length;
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

            // Main Image preview
            $('#image').on('change', function(event) {
                let file = event.target.files[0];
                if (file) {
                    if (file.size > 5 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'Image size should be less than 5MB.',
                            confirmButtonColor: '#d33'
                        });
                        $(this).val('');
                        $('#imagePreview').html(
                            '<div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 150px;"><i class="ti ti-cloud-upload fs-1 text-muted"></i></div>'
                        );
                        return;
                    }
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#imagePreview').html(
                            `<img src="${e.target.result}" class="img-fluid rounded" style="max-height: 150px;"><div class="small text-muted mt-1">${(file.size / 1024).toFixed(2)} KB</div>`
                        );
                    };
                    reader.readAsDataURL(file);
                }
                $(this).removeClass('is-invalid');
                $('#image-error').text('');
            });

            // Thumbnail preview
            $('#thumbnail_image').on('change', function(event) {
                let file = event.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'Thumbnail size should be less than 2MB.',
                            confirmButtonColor: '#d33'
                        });
                        $(this).val('');
                        $('#thumbnailPreview').html(
                            '<div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 150px;"><i class="ti ti-cloud-upload fs-1 text-muted"></i></div>'
                        );
                        return;
                    }
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#thumbnailPreview').html(
                            `<img src="${e.target.result}" class="img-fluid rounded" style="max-height: 150px;"><div class="small text-muted mt-1">${(file.size / 1024).toFixed(2)} KB</div>`
                        );
                    };
                    reader.readAsDataURL(file);
                }
                $(this).removeClass('is-invalid');
                $('#thumbnail_image-error').text('');
            });

            // Banner preview
            $('#banner_image').on('change', function(event) {
                let file = event.target.files[0];
                if (file) {
                    if (file.size > 10 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'Banner size should be less than 10MB.',
                            confirmButtonColor: '#d33'
                        });
                        $(this).val('');
                        $('#bannerPreview').html(
                            '<div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 150px;"><i class="ti ti-cloud-upload fs-1 text-muted"></i></div>'
                        );
                        return;
                    }
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#bannerPreview').html(
                            `<img src="${e.target.result}" class="img-fluid rounded" style="max-height: 150px; width: 100%; object-fit: cover;"><div class="small text-muted mt-1">${(file.size / 1024).toFixed(2)} KB</div>`
                        );
                    };
                    reader.readAsDataURL(file);
                }
                $(this).removeClass('is-invalid');
                $('#banner_image-error').text('');
            });

            // OG Image preview
            $('#og_image').on('change', function(event) {
                let file = event.target.files[0];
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
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#ogImagePreview').html(
                            `<img src="${e.target.result}" class="img-fluid rounded border" style="max-height: 100px;"><div class="small text-muted mt-1">${(file.size / 1024).toFixed(2)} KB</div>`
                        );
                        $('#socialImagePreview').html(
                            `<img src="${e.target.result}" style="width: 120px; height: 63px; object-fit: cover;">`
                        );
                    };
                    reader.readAsDataURL(file);
                }
                $(this).removeClass('is-invalid');
                $('#og_image-error').text('');
            });

            // Remove error on any input change
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
                $('#' + $(this).attr('name') + '-error').text('');
            });

            // Form submission
            $('#categoryForm').on('submit', function(e) {
                e.preventDefault();

                if (formSubmitting) return false;

                let isValid = true;
                let nameValue = $('#name').val().trim();

                // Validate name field
                if (!nameValue) {
                    $('#name').addClass('is-invalid');
                    $('#name-error').text('Category name is required');
                    isValid = false;
                } else {
                    $('#name').removeClass('is-invalid');
                    $('#name-error').text('');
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
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...');
                btn.prop('disabled', true);

                let formData = new FormData(this);

                // Ensure name is in FormData
                if (!formData.has('name') || !formData.get('name')) {
                    formData.set('name', nameValue);
                }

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
                            }).then(() => {
                                window.location.href =
                                    (phase1Data.v4);
                            });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            $.each(errors, function(field, messages) {
                                $('#' + field).addClass('is-invalid');
                                $('#' + field + '-error').text(messages[0]);
                            });
                            $('html, body').animate({
                                scrollTop: $('.is-invalid:first').offset().top - 100
                            }, 500);
                        } else if (xhr.status === 403) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Permission Denied!',
                                text: xhr.responseJSON?.message ||
                                    'You do not have permission to perform this action.',
                                confirmButtonColor: '#d33'
                            });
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
    