const phase1Data = document.getElementById("phase1-2c50073a3981").dataset;

        $(document).ready(function() {
            let formSubmitting = false;

            // Initialize Choices.js with data-choices attribute
            const element = document.getElementById('choices-multiple-remove-button');
            if (element) {
                const choices = new Choices(element, {
                    removeItemButton: true,
                    removeItems: true,
                    duplicateItemsAllowed: false,
                    placeholder: true,
                    placeholderValue: 'Select categories',
                    searchEnabled: true,
                    searchChoices: true,
                    searchResultLimit: 20,
                    shouldSort: true,
                    itemSelectText: '',
                    addItems: false,
                    noResultsText: 'No categories found',
                    noChoicesText: 'No categories available',
                    renderSelectedChoices: 'auto'
                });

                // Store choices instance for select/deselect all
                window.choicesInstance = choices;
            }

            // Slug preview
            $('#name').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                $('#slug-preview').text(slug || 'brand-slug');
                updateSEOPreview();

                let code = $('#code').val();
                if (!code) {
                    let autoCode = $(this).val().toUpperCase().replace(/[^A-Z0-9]+/g, '');
                    $('#code').val(autoCode);
                }
                $(this).removeClass('is-invalid');
                $('#name-error').text('');
            });

            function updateSEOPreview() {
                let title = $('#meta_title').val() || $('#name').val() || 'Brand Name';
                let desc = $('#meta_description').val() || $('#description').val() || 'Brand description...';
                let slug = $('#name').val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') ||
                    'brand-slug';
                $('#seo-preview-title').text(title.substring(0, 70));
                $('#seo-preview-url').text((phase1Data.v0 + '/brand/') + slug);
                $('#seo-preview-desc').text(desc.substring(0, 160));
            }

            // Character counters
            $('#description').on('keyup', function() {
                let length = $(this).val().length;
                $('#descCount').text(length + '/1000 characters');
                if (length > 1000) $('#descCount').addClass('text-danger');
                else $('#descCount').removeClass('text-danger');
                updateSEOPreview();
                $(this).removeClass('is-invalid');
                $('#description-error').text('');
            });

            $('#meta_title').on('keyup', function() {
                let len = $(this).val().length;
                $('#metaTitleCount').text(len + '/70 characters');
                if (len > 70) $('#metaTitleCount').addClass('text-danger');
                else $('#metaTitleCount').removeClass('text-danger');
                updateSEOPreview();
                $(this).removeClass('is-invalid');
                $('#meta_title-error').text('');
            });

            $('#meta_description').on('keyup', function() {
                let len = $(this).val().length;
                $('#metaDescCount').text(len + '/160 characters');
                if (len > 160) $('#metaDescCount').addClass('text-danger');
                else $('#metaDescCount').removeClass('text-danger');
                updateSEOPreview();
                $(this).removeClass('is-invalid');
                $('#meta_description-error').text('');
            });

            // Logo preview
            $('#logo').on('change', function(event) {
                let file = event.target.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'Logo size should be less than 2MB.',
                            confirmButtonColor: '#d33'
                        });
                        $(this).val('');
                        $('#logoPreview').html(
                            '<div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 150px;"><i class="ti ti-cloud-upload fs-1 text-muted"></i></div>'
                            );
                        return;
                    }
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#logoPreview').html(
                            `<img src="${e.target.result}" class="img-fluid rounded" style="max-height: 150px;"><div class="small text-muted mt-1">${(file.size / 1024).toFixed(2)} KB</div>`
                            );
                    };
                    reader.readAsDataURL(file);
                }
                $(this).removeClass('is-invalid');
                $('#logo-error').text('');
            });

            // Banner preview
            $('#banner').on('change', function(event) {
                let file = event.target.files[0];
                if (file) {
                    if (file.size > 5 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'File Too Large',
                            text: 'Banner size should be less than 5MB.',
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
                $('#banner-error').text('');
            });

            // Select/Deselect all categories using Choices.js
            $('#selectAllCategories').on('click', function() {
                if (window.choicesInstance) {
                    const selectElement = document.getElementById('choices-multiple-remove-button');
                    const allValues = Array.from(selectElement.options)
                        .filter(option => option.value !== '')
                        .map(option => option.value);
                    window.choicesInstance.setValue(allValues);
                }
            });

            $('#deselectAllCategories').on('click', function() {
                if (window.choicesInstance) {
                    window.choicesInstance.removeActiveItems();
                }
            });

            // Remove error on input
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
                $('#' + $(this).attr('name') + '-error').text('');
            });

            // Form submission
            $('#brandForm').on('submit', function(e) {
                e.preventDefault();
                if (formSubmitting) return;

                let isValid = true;
                if (!$('#name').val().trim()) {
                    $('#name').addClass('is-invalid');
                    $('#name-error').text('Brand name is required');
                    isValid = false;
                }

                if (!isValid) {
                    $('html, body').animate({
                        scrollTop: $('.is-invalid:first').offset().top - 100
                    }, 500);
                    return;
                }

                formSubmitting = true;
                let btn = $('#submitBtn');
                let originalText = btn.html();
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Creating...');
                btn.prop('disabled', true);

                let formData = new FormData(this);
                if (!formData.has('name') || !formData.get('name')) {
                    formData.set('name', $('#name').val().trim());
                }

                $.ajax({
                    url: (phase1Data.v1),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': (phase1Data.v2)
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
                                        (phase1Data.v3);
                                });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'Something went wrong.'
                            });
                            formSubmitting = false;
                            btn.html(originalText);
                            btn.prop('disabled', false);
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
                                    'You do not have permission.'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message ||
                                    'Something went wrong.'
                            });
                        }
                        formSubmitting = false;
                        btn.html(originalText);
                        btn.prop('disabled', false);
                    }
                });
            });

            updateSEOPreview();
        });
    