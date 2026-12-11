const phase1Data = document.getElementById("phase1-1b6946cb69a9").dataset;

        $(document).ready(function() {
            // Initialize Choices.js for categories (MULTI SELECT with remove button)
            const categoriesSelect = document.getElementById('choices-categories');
            let choicesInstance = null;

            if (categoriesSelect) {
                choicesInstance = new Choices(categoriesSelect, {
                    removeItemButton: true,
                    removeItems: true,
                    duplicateItemsAllowed: false,
                    placeholder: true,
                    placeholderValue: 'Select categories for this size',
                    searchEnabled: true,
                    searchChoices: true,
                    searchResultLimit: 10,
                    shouldSort: true,
                    itemSelectText: '',
                    noChoicesText: 'No categories available',
                    noResultsText: 'No categories found',
                });

                // Remove error when selection changes
                categoriesSelect.addEventListener('change', function() {
                    let selectedValues = choicesInstance.getValue(true);
                    if (selectedValues && selectedValues.length > 0) {
                        $('#choices-categories').removeClass('is-invalid');
                        $('#category_ids-error').text('');
                    }
                });
            }

            let formSubmitting = false;

            // Auto-generate slug preview
            $('#name').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                let gender = $('#gender').val().toLowerCase();
                if (gender && gender !== 'unisex') {
                    slug = slug + '-' + gender;
                }
                $('#slug-preview').text(slug || 'size-slug');
                updateSEOPreview();
                updateSocialPreview();
                $(this).removeClass('is-invalid');
                $('#name-error').text('');
            });

            $('#gender').on('change', function() {
                let name = $('#name').val();
                if (name) {
                    let slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                    let gender = $(this).val().toLowerCase();
                    if (gender && gender !== 'unisex') {
                        slug = slug + '-' + gender;
                    }
                    $('#slug-preview').text(slug);
                    updateSEOPreview();
                    updateSocialPreview();
                }
                $(this).removeClass('is-invalid');
                $('#gender-error').text('');
            });

            // Update SEO preview
            function updateSEOPreview() {
                let title = $('#meta_title').val() || $('#name').val() || 'Size Name';
                let desc = $('#meta_description').val() || $('#description').val() ||
                    'Size description will appear here...';
                let slug = $('#slug-preview').text() || 'size-slug';

                $('#seo-preview-title').text(title.substring(0, 70));
                $('#seo-preview-url').text((phase1Data.v0 + '/size/') + slug);
                $('#seo-preview-desc').text(desc.substring(0, 160));
            }

            // Update social preview
            function updateSocialPreview() {
                let title = $('#og_title').val() || $('#meta_title').val() || $('#name').val() || 'Size Name';
                let desc = $('#og_description').val() || $('#meta_description').val() || $('#description').val() ||
                    'Size description...';
                let slug = $('#slug-preview').text() || 'size-slug';

                $('#social-preview-title').text(title.substring(0, 60));
                $('#social-preview-desc').text(desc.substring(0, 200));
                $('#social-preview-url').text((phase1Data.v1 + '/size/') + slug);
            }

            // Character counters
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

            // Image preview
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
            });

            // Remove error on input
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
                $('#' + $(this).attr('name') + '-error').text('');
            });

            // Form submission
            $('#sizeForm').on('submit', function(e) {
                e.preventDefault();

                if (formSubmitting) return false;

                let isValid = true;
                let nameValue = $('#name').val().trim();
                let codeValue = $('#code').val().trim();
                let genderValue = $('#gender').val();

                // Get selected values from Choices.js
                let selectedCategories = [];
                if (choicesInstance) {
                    selectedCategories = choicesInstance.getValue(true);
                }

                // Alternative: Get from original select element
                let selectElement = document.getElementById('choices-categories');
                if (selectElement && (!selectedCategories || selectedCategories.length === 0)) {
                    selectedCategories = Array.from(selectElement.selectedOptions).map(option => option
                        .value);
                }

                // Name validation
                if (!nameValue) {
                    $('#name').addClass('is-invalid');
                    $('#name-error').text('Size name is required');
                    isValid = false;
                } else {
                    $('#name').removeClass('is-invalid');
                    $('#name-error').text('');
                }

                // Code validation
                if (!codeValue) {
                    $('#code').addClass('is-invalid');
                    $('#code-error').text('Size code is required');
                    isValid = false;
                } else {
                    $('#code').removeClass('is-invalid');
                    $('#code-error').text('');
                }

                // Gender validation
                if (!genderValue) {
                    $('#gender').addClass('is-invalid');
                    $('#gender-error').text('Please select a gender');
                    isValid = false;
                } else {
                    $('#gender').removeClass('is-invalid');
                    $('#gender-error').text('');
                }

                // Categories validation
                if (!selectedCategories || selectedCategories.length === 0) {
                    $('#choices-categories').addClass('is-invalid');
                    $('#category_ids-error').text('Please select at least one category');
                    isValid = false;
                } else {
                    $('#choices-categories').removeClass('is-invalid');
                    $('#category_ids-error').text('');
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

                // Ensure category_ids are in FormData
                formData.delete('category_ids[]');
                if (selectedCategories && selectedCategories.length > 0) {
                    selectedCategories.forEach(categoryId => {
                        formData.append('category_ids[]', categoryId);
                    });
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
                                })
                                .then(() => {
                                    window.location.href =
                                        (phase1Data.v4);
                                });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            $.each(errors, function(field, messages) {
                                if (field === 'category_ids') {
                                    $('#choices-categories').addClass('is-invalid');
                                    $('#category_ids-error').text(messages[0]);
                                } else {
                                    $('#' + field).addClass('is-invalid');
                                    $('#' + field + '-error').text(messages[0]);
                                }
                            });
                            $('html, body').animate({
                                scrollTop: $('.is-invalid:first').offset().top - 100
                            }, 500);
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
    