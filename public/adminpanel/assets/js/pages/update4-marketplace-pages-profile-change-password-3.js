const __panelU4_d1949a02ca48 = Array.from({length:1}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
            field.setAttribute('type', type);
        }

        $(document).ready(function() {
            let isSubmitting = false;

            // Real-time password match validation
            $('#password, #password_confirmation').on('keyup', function() {
                const password = $('#password').val();
                const confirm = $('#password_confirmation').val();

                if (confirm !== '') {
                    if (password !== confirm) {
                        $('#password_confirmation').addClass('is-invalid');
                        $('#password-match-error').show();
                    } else {
                        $('#password_confirmation').removeClass('is-invalid');
                        $('#password-match-error').hide();
                    }
                } else {
                    $('#password_confirmation').removeClass('is-invalid');
                    $('#password-match-error').hide();
                }
            });

            // Password strength indicator (optional)
            $('#password').on('keyup', function() {
                const password = $(this).val();
                const strength = getPasswordStrength(password);

                // Remove existing strength indicator
                $('.password-strength').remove();

                if (password.length > 0) {
                    let strengthClass = '';
                    let strengthText = '';

                    if (strength === 'weak') {
                        strengthClass = 'text-danger';
                        strengthText = 'Weak';
                    } else if (strength === 'medium') {
                        strengthClass = 'text-warning';
                        strengthText = 'Medium';
                    } else if (strength === 'strong') {
                        strengthClass = 'text-success';
                        strengthText = 'Strong';
                    }

                    $(this).after(
                        `<small class="password-strength ${strengthClass} d-block mt-1">Password Strength: ${strengthText}</small>`
                        );
                }
            });

            function getPasswordStrength(password) {
                let strength = 0;
                if (password.length >= 8) strength++;
                if (password.match(/[a-z]+/)) strength++;
                if (password.match(/[A-Z]+/)) strength++;
                if (password.match(/[0-9]+/)) strength++;
                if (password.match(/[$@#&!]+/)) strength++;

                if (strength <= 2) return 'weak';
                if (strength <= 4) return 'medium';
                return 'strong';
            }

            // Remove error on input
            $('input').on('input', function() {
                $(this).removeClass('is-invalid');
                $('.invalid-feedback').hide();
            });

            // Form submission
            $('#passwordForm').on('submit', function(e) {
                e.preventDefault();

                if (isSubmitting) {
                    return false;
                }

                let isValid = true;
                let firstInvalid = null;

                // Validate current password
                if (!$('#current_password').val()) {
                    $('#current_password').addClass('is-invalid');
                    isValid = false;
                    if (!firstInvalid) firstInvalid = $('#current_password');
                }

                // Validate new password
                const password = $('#password').val();
                if (!password) {
                    $('#password').addClass('is-invalid');
                    isValid = false;
                    if (!firstInvalid) firstInvalid = $('#password');
                } else if (password.length < 8) {
                    $('#password').addClass('is-invalid');
                    $('#password').after(
                        '<div class="invalid-feedback d-block">Password must be at least 8 characters</div>'
                        );
                    isValid = false;
                    if (!firstInvalid) firstInvalid = $('#password');
                }

                // Validate password confirmation
                const confirm = $('#password_confirmation').val();
                if (!confirm) {
                    $('#password_confirmation').addClass('is-invalid');
                    isValid = false;
                    if (!firstInvalid) firstInvalid = $('#password_confirmation');
                } else if (password !== confirm) {
                    $('#password_confirmation').addClass('is-invalid');
                    $('#password-match-error').show();
                    isValid = false;
                    if (!firstInvalid) firstInvalid = $('#password_confirmation');
                }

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
                        text: 'Please check the form for errors',
                        confirmButtonColor: '#d33'
                    });
                    return false;
                }

                isSubmitting = true;
                const $submitBtn = $('#submitBtn');
                const originalText = $submitBtn.html();

                // Disable button and show loading
                $submitBtn.prop('disabled', true);
                $submitBtn.html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Changing Password...');

                // Submit via AJAX
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: $(this).serialize(),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message ||
                                    'Password changed successfully!',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href = response.redirect_url ||
                                    (String(__panelU4_d1949a02ca48[0] ?? ''));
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
                                    $input.after(
                                        '<div class="invalid-feedback d-block">' +
                                        messages[0] + '</div>');
                                }
                            });
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error',
                                text: 'Please check the form for errors',
                                confirmButtonColor: '#d33'
                            });
                        } else if (xhr.status === 401) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Current password is incorrect',
                                confirmButtonColor: '#d33'
                            });
                            $('#current_password').addClass('is-invalid');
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
        });
    