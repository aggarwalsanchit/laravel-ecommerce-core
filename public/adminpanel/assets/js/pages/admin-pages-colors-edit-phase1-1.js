const phase1Data = document.getElementById("phase1-10bba0fa45bd").dataset;

        $(document).ready(function() {
            let formSubmitting = false;

            $('#name').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                if (slug) $('#slug-preview').text(slug);
                updateSEOPreview();
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#name-error').text('');
            });

            $('#code').on('input', function() {
                let code = $(this).val();
                if (code.match(/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/)) {
                    $('#colorPreview').css('background-color', code);
                    $(this).removeClass('is-invalid');
                    $('#code-error').text('');
                } else {
                    $('#colorPreview').css('background-color', '#000000');
                }
            });

            function updateSEOPreview() {
                let title = $('#meta_title').val() || $('#name').val() || 'Color Name';
                let desc = $('#meta_description').val() || $('#description').val() ||
                    'Color description will appear here...';
                let slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    (phase1Data.v0);
                $('#seo-preview-title').text(title.substring(0, 70));
                $('#seo-preview-url').text((phase1Data.v1 + '/color/') + slug);
                $('#seo-preview-desc').text(desc.substring(0, 160));
            }

            function updateSocialPreview() {
                let title = $('#og_title').val() || $('#meta_title').val() || $('#name').val() || 'Color Name';
                let desc = $('#og_description').val() || $('#meta_description').val() || $('#description').val() ||
                    'Color description...';
                let slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    (phase1Data.v2);
                $('#social-preview-title').text(title.substring(0, 60));
                $('#social-preview-desc').text(desc.substring(0, 200));
                $('#social-preview-url').text((phase1Data.v3 + '/color/') + slug);
            }

            $('#meta_title').on('keyup', function() {
                let length = $(this).val().length;
                $('#metaTitleCount').text(length + '/70 characters');
                updateSEOPreview();
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#meta_title-error').text('');
            });

            $('#meta_description').on('keyup', function() {
                let length = $(this).val().length;
                $('#metaDescCount').text(length + '/160 characters');
                updateSEOPreview();
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#meta_description-error').text('');
            });

            $('#image').on('change', function(event) {
                let file = event.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'Image size should be less than 2MB.',
                            confirmButtonColor: '#d33'
                        });
                        $(this).val('');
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
            });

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
            });

            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
                $('#' + $(this).attr('name') + '-error').text('');
            });

            $('#colorForm').on('submit', function(e) {
                e.preventDefault();
                if (formSubmitting) return false;

                let isValid = true;
                let nameValue = $('#name').val().trim();
                let codeValue = $('#code').val().trim();

                if (!nameValue) {
                    $('#name').addClass('is-invalid');
                    $('#name-error').text('Color name is required');
                    isValid = false;
                }

                if (!codeValue) {
                    $('#code').addClass('is-invalid');
                    $('#code-error').text('Hex code is required');
                    isValid = false;
                } else if (!codeValue.match(/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/)) {
                    $('#code').addClass('is-invalid');
                    $('#code-error').text('Please enter a valid hex code');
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
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Updating...');
                btn.prop('disabled', true);

                let formData = new FormData(this);

                $.ajax({
                    url: (phase1Data.v4),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': (phase1Data.v5)
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                })
                                .then(() => {
                                    window.location.href =
                                        (phase1Data.v6);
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
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message ||
                                    'Something went wrong.',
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

            updateSEOPreview();
            updateSocialPreview();
        });
    