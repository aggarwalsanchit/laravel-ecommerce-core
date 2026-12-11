const __panelU4_8a5c8f469367 = Array.from({length:4}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

    // Country uses the native form-select, matching the State and Business Type fields.
    // Initialize Choices.js for categories multi-select
    const categoriesSelect = document.getElementById('categories_select');
    if (categoriesSelect) {
        new Choices(categoriesSelect, {
            removeItemButton: true,
            placeholder: 'Select categories...',
            placeholderValue: 'Select categories...',
            searchEnabled: true,
            searchChoices: true,
            searchResultLimit: 10,
            shouldSort: false,
            itemSelectText: '',
        });
    }

    function previewImage(input, previewId) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#' + previewId).html('<img src="' + e.target.result + '" width="80" class="rounded border">');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewDocument(input, previewId) {
        if (input.files && input.files[0]) {
            var file = input.files[0];
            var fileType = file.type;
            var fileName = file.name;

            if (fileType === 'application/pdf') {
                $('#' + previewId).html('<a href="' + URL.createObjectURL(file) +
                    '" target="_blank" class="btn btn-sm btn-outline-danger"><i class="ti ti-file-type-pdf"></i> View PDF: ' +
                    '</a>');
                $('#' + previewId + ' a').append(document.createTextNode(fileName));
            } else if (fileType.startsWith('image/')) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#' + previewId).html('<img src="' + e.target.result +
                        '" width="80" class="rounded border">');
                };
                reader.readAsDataURL(file);
            }
            $(input).data('has-new-file', true);
        }
    }

    // Auto-generate slug from shop name
    $('#shop_name').on('keyup', function() {
        if (__panelU4_8a5c8f469367[0]) return;
        let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        $('#shop_slug').val(slug);
    });

    // Country change - update phone code and load states
    $('#country_id').on('change', function() {
        const countryId = this.value;

        // Phone code from native <option>
        const selectedOption = this.querySelector(`option[value="${countryId}"]`);
        if (selectedOption?.dataset.phonecode) {
            $('#shop_phone_code').val(selectedOption.dataset.phonecode);
        }

        const state = $('#state_id');
        state.empty().append(new Option('Select State', '')).prop('disabled', true);
        if (!countryId) {
            $('#shop_phone_code').val('');
            return;
        }
        $.get((String(__panelU4_8a5c8f469367[1] ?? '')), {
                country_id: countryId
            })
            .done(function(response) {
                if ($('#country_id').val() !== countryId) return;
                response.forEach(item => state.append(new Option(item.name, item.id)));
                state.prop('disabled', false);
            });
    });

    // Trigger on page load to set initial phone code
    if ($('#country_id').val()) {
        let initialPhonecode = $('#country_id').find(':selected').data('phonecode');
        if (initialPhonecode) {
            $('#shop_phone_code').val(initialPhonecode);
        }
    }

    $(document).ready(function() {
        let formSubmitting = false;
        let tabs = ['personal', 'shop', 'tax', 'bank', 'documents'];

        function updateButtonText() {
            if (__panelU4_8a5c8f469367[2]) {
                $('#submitBtn').html(['tax','bank'].includes($('#currentTab').val()) ? '<i class="ti ti-device-floppy"></i> Submit Changes for Review' : '<i class="ti ti-device-floppy"></i> Save Changes');
                return;
            }
            $('#submitBtn').html($('#currentTab').val() === 'documents' ?
                '<i class="ti ti-check"></i> Save & Submit for Approval' :
                '<i class="ti ti-device-floppy"></i> Save & Continue');
        }
        updateButtonText();
        $('#profileTabs button').on('shown.bs.tab', function() {
            $('#currentTab').val(this.id.replace('-tab', ''));
            $('#prevBtn').toggle(getCurrentTabIndex() > 0);
            updateButtonText();
        });
        if (__panelU4_8a5c8f469367[3]) {
            const requestedTab = new URLSearchParams(window.location.search).get('tab');
            if (tabs.includes(requestedTab)) showTabByIndex(tabs.indexOf(requestedTab));
        }
        $('.step-item').on('click', function() {
            showTabByIndex(tabs.indexOf($(this).data('tab')));
        });

        function getCurrentTabIndex() {
            return tabs.indexOf($('#currentTab').val());
        }

        function showTabByIndex(index) {
            if (index >= 0 && index < tabs.length) {
                bootstrap.Tab.getOrCreateInstance(document.getElementById(tabs[index] + '-tab')).show();
            }
        }

        $('#prevBtn').on('click', function() {
            let currentIndex = getCurrentTabIndex();
            if (currentIndex > 0) {
                showTabByIndex(currentIndex - 1);
            }
        });

        $('.document-input').each(function() {
            let hasExisting = $(this).siblings('.mt-2').find('.badge.bg-success').length > 0;
            if (hasExisting) {
                $(this).data('has-existing', true);
            }
        });

        $('#profileForm').on('submit', function(e) {
            e.preventDefault();
            if (formSubmitting) return false;

            let currentTabValue = $('#currentTab').val();
            let isValid = true;
            let firstInvalid = null;

            $('#' + currentTabValue + ' [data-required="true"]:enabled').each(function() {
                let $field = $(this);
                let fieldType = $field.attr('type');
                let fieldValue = $field.val();
                let tagName = $field.prop('tagName');

                $field.removeClass('is-invalid');
                $field.next('.invalid-feedback').remove();

                if (fieldType === 'file') {
                    let hasExisting = $field.data('has-existing') === true || $field.data(
                        'has-existing') === 'true';
                    let hasNewFile = $field[0].files.length > 0;

                    // Check if there's an existing file or a new file uploaded
                    if (!hasExisting && !hasNewFile && (!fieldValue || fieldValue === '')) {
                        $field.addClass('is-invalid');
                        $field.after(
                            '<div class="invalid-feedback d-block">This field is required</div>'
                        );
                        isValid = false;
                        if (!firstInvalid) firstInvalid = $field;
                    }
                } else if (tagName === 'SELECT' && $field.prop('multiple')) {
                    if (!fieldValue || fieldValue.length === 0) {
                        $field.addClass('is-invalid');
                        $field.after(
                            '<div class="invalid-feedback d-block">Please select at least one category</div>'
                        );
                        isValid = false;
                        if (!firstInvalid) firstInvalid = $field;
                    }
                } else {
                    if (!fieldValue || fieldValue.toString().trim() === '') {
                        $field.addClass('is-invalid');
                        $field.after(
                            '<div class="invalid-feedback d-block">This field is required</div>'
                        );
                        isValid = false;
                        if (!firstInvalid) firstInvalid = $field;
                    }
                }
            });

            if (!isValid) {
                if (firstInvalid) {
                    $('html, body').animate({
                        scrollTop: firstInvalid.offset().top - 150
                    }, 500);
                    firstInvalid.focus();
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    text: 'Please fill all required fields',
                    confirmButtonColor: '#d33'
                });
                return false;
            }

            formSubmitting = true;
            let formData = new FormData();
            formData.append('_token', $(this).find('[name="_token"]').val());
            $('#' + currentTabValue).find('input, select, textarea').each(function() {
                if (!this.name || this.disabled) return;
                if (this.type === 'file') Array.from(this.files).forEach(file => formData.append(this.name, file));
                else if (this.type === 'checkbox' || this.type === 'radio') {
                    if (this.checked) formData.append(this.name, this.value);
                } else if (this.multiple) Array.from(this.selectedOptions).forEach(option => formData.append(this.name, option.value));
                else formData.append(this.name, this.value);
            });
            let btn = $('#submitBtn');
            let originalText = btn.html();
            btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
            btn.prop('disabled', true);
            formData.set('tab', $('#currentTab').val());

            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        $('#progressBar').css('width', response.completion_percentage +
                            '%');
                        $('#completionPercentage').text(response.completion_percentage);

                        // Update button text based on new percentage
                        updateButtonText(response.completion_percentage);

                        $('#' + currentTabValue + ' input[type="file"]').each(function() {
                            if (this.files.length) {
                                $(this).data('has-existing', true).val('');
                            }
                        });

                        Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            })
                            .then(() => {
                                if (response.reload) {
                                    const url = new URL(window.location.href);
                                    url.searchParams.set('tab', currentTabValue);
                                    window.location.href = url.toString();
                                } else if (response.is_complete && response.redirect_url) {
                                    window.location.href = response.redirect_url;
                                } else if (response.next_tab) {
                                    let nextTabIndex = tabs.indexOf(response.next_tab);
                                    if (nextTabIndex !== -1) showTabByIndex(
                                        nextTabIndex);
                                }
                            });
                    }
                    formSubmitting = false;
                    updateButtonText();
                    btn.prop('disabled', false);
                },
                error: function(xhr) {
                    formSubmitting = false;
                    updateButtonText();
                    btn.prop('disabled', false);
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(field, messages) {
                            let name = field.startsWith('categories.') || field === 'categories' ? 'categories[]' : field.replace(/^documents\.(.+)$/, 'documents[$1]');
                            let input = $('#' + currentTabValue).find('[name]').filter(function() {
                                return this.name === name;
                            });
                            input.addClass('is-invalid');
                            if (!input.next('.invalid-feedback').length) {
                                $('<div>', {
                                    class: 'invalid-feedback d-block',
                                    text: messages[0]
                                }).insertAfter(input.closest('.choices').length ? input.closest('.choices') : input);
                            }
                        });
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            text: Object.values(errors || {}).flat().join(' ') || 'Please check the form for errors',
                            confirmButtonColor: '#d33'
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
                }
            });
        });

        $('input, select, textarea').on('input change', function() {
            $(this).removeClass('is-invalid');
            $(this).next('.invalid-feedback').remove();
        });
    });
