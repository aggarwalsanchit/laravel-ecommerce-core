const __panelU4_cf5eb2b90bf0 = Array.from({length:2}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            let isSubmitting = false;

            // Set max date to today (disable future dates)
            const today = new Date().toISOString().split('T')[0];
            $('#birth_date').attr('max', today);

            // Birth date validation
            $('#birth_date').on('change', function() {
                const selectedDate = $(this).val();
                if (selectedDate > today) {
                    $(this).val('');
                    Swal.fire({
                        icon: 'warning',
                        title: 'Invalid Date',
                        text: 'Birth date cannot be in the future!',
                        timer: 2000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
            });

            // Initialize Select2 for country dropdown
            $('#country_id').select2({
                placeholder: 'Search country...',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#country_id').parent()
            });

            // Initialize Select2 for state dropdown
            $('#state_id').select2({
                placeholder: 'Select State',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#state_id').parent()
            });

            // Function to update state dropdown
            function updateStates(countryId, selectedStateId = null) {
                if (countryId && countryId !== '') {
                    $.ajax({
                        url: '/marketplace/location/states/' + countryId,
                        type: 'GET',
                        dataType: 'json',
                        success: function(response) {
                            const $stateSelect = $('#state_id');

                            // Clear existing options
                            $stateSelect.empty();
                            $stateSelect.append('<option value="">Select State</option>');

                            // Populate states
                            if (Array.isArray(response) && response.length > 0) {
                                $.each(response, function(index, state) {
                                    const selected = (selectedStateId == state.id) ?
                                        'selected' : '';
                                    $stateSelect.append('<option value="' + state.id + '" ' +
                                        selected + '>' + state.name + '</option>');
                                });
                            }

                            // Refresh Select2 to show new options
                            $stateSelect.trigger('change');
                        },
                        error: function(xhr) {
                            console.error('Error loading states:', xhr);
                        }
                    });
                } else {
                    const $stateSelect = $('#state_id');
                    $stateSelect.empty();
                    $stateSelect.append('<option value="">Select State</option>');
                    $stateSelect.trigger('change');
                }
            }

            // Country change event
            $('#country_id').on('change', function() {
                const countryId = $(this).val();
                const selectedOption = $(this).find('option:selected');
                const phoneCode = selectedOption.data('phone-code');

                if (phoneCode) {
                    $('#phone_code').val(phoneCode);
                } else {
                    $('#phone_code').val('');
                }

                updateStates(countryId);
            });

            // Load states on page load if country is already selected
            const originalCountryId = $('#country_id').val();
            const originalStateId = __panelU4_cf5eb2b90bf0[0];

            if (originalCountryId && originalCountryId !== '') {
                setTimeout(function() {
                    updateStates(originalCountryId, originalStateId);
                }, 100);
            }

            // Set initial phone code
            const initialPhoneCode = $('#country_id').find('option:selected').data('phone-code');
            if (initialPhoneCode) {
                $('#phone_code').val(initialPhoneCode);
            }

            // Avatar preview
            $('#avatar_input').on('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const imgHtml =
                            `<img src="${e.target.result}" id="avatarPreview" class="rounded-circle" width="100" height="100" style="object-fit: cover; border: 3px solid #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">`;
                        $('#avatarContainer').html(imgHtml);
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Update avatar when name changes
            $('#vendor_name').on('keyup', function() {
                const name = $(this).val();
                const firstChar = name.charAt(0).toUpperCase();

                const currentContent = $('#avatarContainer').html();
                if (currentContent.includes('img')) {
                    return;
                }

                const colors = ['#0d6efd', '#198754', '#dc3545', '#fd7e14', '#6f42c1', '#20c997', '#0dcaf0',
                    '#d63384'
                ];
                const colorIndex = Math.abs(this.value.split('').reduce((a, b) => a + b.charCodeAt(0), 0)) %
                    colors.length;
                const bgColor = colors[colorIndex];

                $('#avatarContainer').html(`
                    <div id="avatarPreview" class="rounded-circle d-flex align-items-center justify-content-center text-white"
                        style="width: 100px; height: 100px; font-size: 40px; font-weight: 500; background-color: ${bgColor}; border: 3px solid #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        ${firstChar || 'A'}
                    </div>
                `);
            });

            // Form submission with button disable
            $('#profileForm').on('submit', function(e) {
                e.preventDefault();

                if (isSubmitting) {
                    return false;
                }

                // Basic validation
                let isValid = true;
                let firstInvalid = null;

                // Validate required fields
                $('#profileForm [required]').each(function() {
                    if (!$(this).val()) {
                        $(this).addClass('is-invalid');
                        isValid = false;
                        if (!firstInvalid) firstInvalid = $(this);
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });

                if (!isValid) {
                    if (firstInvalid) {
                        $('html, body').animate({
                            scrollTop: firstInvalid.offset().top - 100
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

                isSubmitting = true;
                const $submitBtn = $('#submitBtn');
                const originalText = $submitBtn.html();

                // Disable button and show loading
                $submitBtn.prop('disabled', true);
                $submitBtn.html('<span class="spinner-border spinner-border-sm me-1"></span> Updating...');

                // Submit form via AJAX
                const formData = new FormData(this);

                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message ||
                                    'Profile updated successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href = response.redirect_url ||
                                    (String(__panelU4_cf5eb2b90bf0[1] ?? ''));
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'Something went wrong!',
                                confirmButtonColor: '#d33'
                            });
                            $submitBtn.prop('disabled', false);
                            $submitBtn.html(originalText);
                            isSubmitting = false;
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            const errors = xhr.responseJSON.errors;
                            $.each(errors, function(field, messages) {
                                const $input = $('[name="' + field + '"]');
                                $input.addClass('is-invalid');
                                if (!$input.next('.invalid-feedback').length) {
                                    $input.after('<div class="invalid-feedback">' +
                                        messages[0] + '</div>');
                                }
                            });
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error',
                                text: 'Please check the form for errors',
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
                        $submitBtn.prop('disabled', false);
                        $submitBtn.html(originalText);
                        isSubmitting = false;
                    }
                });
            });

            // Remove error on input
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
                $(this).next('.invalid-feedback').remove();
            });
        });
    