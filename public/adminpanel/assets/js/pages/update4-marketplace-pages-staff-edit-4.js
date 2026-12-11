const __panelU4_783e75a5d3f9 = Array.from({length:6}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            let formSubmitting = false;
            let currentRole = $('#role').val();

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

            // Function to update states
            function updateStates(countryId, selectedStateId = null) {
                if (countryId && countryId !== '') {
                    $.ajax({
                        url: '/marketplace/location/states/' + countryId,
                        type: 'GET',
                        dataType: 'json',
                        success: function(response) {
                            const $stateSelect = $('#state_id');
                            $stateSelect.empty();
                            $stateSelect.append('<option value="">Select State</option>');

                            if (Array.isArray(response) && response.length > 0) {
                                $.each(response, function(index, state) {
                                    const selected = (selectedStateId == state.id) ?
                                        'selected' : '';
                                    $stateSelect.append('<option value="' + state.id + '" ' +
                                        selected + '>' + state.name + '</option>');
                                });
                            }
                            $stateSelect.trigger('change');
                        },
                        error: function(xhr) {
                            console.error('Error loading states:', xhr);
                        }
                    });
                } else {
                    $('#state_id').empty();
                    $('#state_id').append('<option value="">Select State</option>');
                    $('#state_id').trigger('change');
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

            // Load states on page load
            const originalCountryId = $('#country_id').val();
            const originalStateId = __panelU4_783e75a5d3f9[0];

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

            // Show permissions for current role (from backend data)
            if (currentRole) {
                let selectedOption = $('#role').find(':selected');
                let permissions = selectedOption.data('permissions');

                if (permissions && permissions.length > 0) {
                    let permissionsHtml = '';
                    permissions.forEach(function(permission) {
                        permissionsHtml += '<span class="badge bg-info-subtle text-info p-2">' +
                            '<i class="ti ti-lock me-1"></i>' + permission +
                            '</span>';
                    });
                    $('#permissionsList').html(permissionsHtml);
                    $('#permissionsPreview').fadeIn();
                }
            }

            // Real-time password confirmation validation
            function validatePasswordConfirmation() {
                let password = $('#password').val();
                let confirm = $('#password_confirmation').val();

                if (confirm !== '') {
                    if (password !== confirm) {
                        $('#password_confirmation').addClass('is-invalid');
                        $('#password_confirmation-error').text('Passwords do not match!');
                        return false;
                    } else if (password !== '' && confirm !== '') {
                        $('#password_confirmation').removeClass('is-invalid');
                        $('#password_confirmation-error').text('');
                        return true;
                    }
                }
                return true;
            }

            // Real-time validation for password confirmation
            $('#password_confirmation').on('keyup', function() {
                if ($('#password').val() !== '') {
                    validatePasswordConfirmation();
                }
            });

            $('#password').on('keyup', function() {
                if ($('#password_confirmation').val() !== '') {
                    validatePasswordConfirmation();
                }
            });

            // Remove error on input
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
                $('#' + $(this).attr('name') + '-error').text('');
            });

            // Role selection with permissions preview (using backend data)
            $('#role').on('change', function() {
                let selectedOption = $(this).find(':selected');
                let permissions = selectedOption.data('permissions');

                if (selectedOption.val() && permissions && permissions.length > 0) {
                    let permissionsHtml = '';
                    permissions.forEach(function(permission) {
                        permissionsHtml += '<span class="badge bg-info-subtle text-info p-2">' +
                            '<i class="ti ti-lock me-1"></i>' + permission +
                            '</span>';
                    });
                    $('#permissionsList').html(permissionsHtml);
                    $('#permissionsPreview').fadeIn();
                } else {
                    $('#permissionsPreview').fadeOut();
                }
            });

            // Avatar preview
            $('#avatar').on('change', function(event) {
                let file = event.target.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#preview').attr('src', e.target.result);
                    };
                    reader.readAsDataURL(file);

                    if (file.size > 2 * 1024 * 1024) {
                        $('#avatar').addClass('is-invalid');
                        $('#avatar-error').text('File size must be less than 2MB');
                        $(this).val('');
                        let originalSrc = __panelU4_783e75a5d3f9[1];
                        $('#preview').attr('src', originalSrc);
                    } else {
                        $('#avatar').removeClass('is-invalid');
                        $('#avatar-error').text('');
                    }
                }
            });

            // Remove avatar checkbox handling
            $('#remove_avatar').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#avatar').prop('disabled', true);
                    $('#preview').attr('src',
                        ('https://ui-avatars.com/api/?name=' + String(__panelU4_783e75a5d3f9[2] ?? '') + '&background=0D6EFD&color=fff&size=100')
                    );
                } else {
                    $('#avatar').prop('disabled', false);
                    $('#preview').attr('src', __panelU4_783e75a5d3f9[3]);
                }
            });

            // Form submission with AJAX
            $('#staffForm').on('submit', function(e) {
                e.preventDefault();

                if (formSubmitting) {
                    return false;
                }

                // Clear all previous errors
                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').text('');

                // Validate required fields
                let isValid = true;

                if (!$('#name').val().trim()) {
                    $('#name').addClass('is-invalid');
                    $('#name-error').text('Name is required');
                    isValid = false;
                }

                if (!$('#email').val().trim()) {
                    $('#email').addClass('is-invalid');
                    $('#email-error').text('Email is required');
                    isValid = false;
                } else if (!isValidEmail($('#email').val())) {
                    $('#email').addClass('is-invalid');
                    $('#email-error').text('Please enter a valid email address');
                    isValid = false;
                }

                // Validate password only if password field is filled
                let password = $('#password').val();
                if (password !== '') {
                    if (password.length < 8) {
                        $('#password').addClass('is-invalid');
                        $('#password-error').text('Password must be at least 8 characters');
                        isValid = false;
                    }

                    if (!$('#password_confirmation').val()) {
                        $('#password_confirmation').addClass('is-invalid');
                        $('#password_confirmation-error').text('Please confirm your password');
                        isValid = false;
                    } else if (password !== $('#password_confirmation').val()) {
                        $('#password_confirmation').addClass('is-invalid');
                        $('#password_confirmation-error').text('Passwords do not match!');
                        isValid = false;
                    }
                }

                if (!$('#role').val()) {
                    $('#role').addClass('is-invalid');
                    $('#role-error').text('Please select a role');
                    isValid = false;
                }

                if (!isValid) {
                    $('html, body').animate({
                        scrollTop: $('.is-invalid:first').offset().top - 100
                    }, 500);
                    return false;
                }

                formSubmitting = true;
                let submitBtn = $('#submitBtn');
                let originalText = submitBtn.html();
                submitBtn.html(
                    '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Updating...'
                );
                submitBtn.prop('disabled', true);

                let formData = new FormData(this);

                $.ajax({
                    url: (String(__panelU4_783e75a5d3f9[4] ?? '')),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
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
                                    (String(__panelU4_783e75a5d3f9[5] ?? ''));
                            });
                        }
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            $.each(errors, function(field, messages) {
                                let input = $('[name="' + field + '"]');
                                input.addClass('is-invalid');

                                let errorDiv = $('#' + field + '-error');
                                if (errorDiv.length) {
                                    errorDiv.text(messages[0]);
                                } else {
                                    input.after('<div class="invalid-feedback">' +
                                        messages[0] + '</div>');
                                }
                            });

                            $('html, body').animate({
                                scrollTop: $('.is-invalid:first').offset().top - 100
                            }, 500);
                        } else if (xhr.status === 403) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'You do not have permission to edit this staff member.',
                                confirmButtonColor: '#d33'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Something went wrong. Please try again.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    },
                    complete: function() {
                        formSubmitting = false;
                        submitBtn.html(originalText);
                        submitBtn.prop('disabled', false);
                    }
                });
            });

            // Email validation helper
            function isValidEmail(email) {
                let regex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
                return regex.test(email);
            }
        });
    