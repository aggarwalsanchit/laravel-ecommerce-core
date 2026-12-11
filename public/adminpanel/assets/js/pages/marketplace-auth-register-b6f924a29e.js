$(document).ready(function() {
            // Password toggle
            $('#togglePassword').on('click', function() {
                const type = $('#password').attr('type') === 'password' ? 'text' : 'password';
                $('#password').attr('type', type);
                $(this).find('i').toggleClass('ti-eye ti-eye-off');
            });

            $('#toggleConfirmPassword').on('click', function() {
                const type = $('#password_confirmation').attr('type') === 'password' ? 'text' : 'password';
                $('#password_confirmation').attr('type', type);
                $(this).find('i').toggleClass('ti-eye ti-eye-off');
            });

            // Auto-generate slug
            $('#shop_name').on('keyup', function() {
                let slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                $('#shop_slug').val(slug);
            });

            // Clear error on input
            $('input').on('input change', function() {
                $(this).removeClass('is-invalid');
                $(this).closest('.mb-3').find('.invalid-feedback').addClass('d-none').text('');
            });

            // Client-side validation before submit
            $('#vendorRegisterForm').on('submit', function(e) {
                let isValid = true;

                // Clear all previous errors
                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').addClass('d-none').text('');

                // Validate Name
                let name = $('#name').val().trim();
                if (name === '') {
                    $('#name').addClass('is-invalid');
                    $('.name-error').removeClass('d-none').text('Please enter your full name');
                    isValid = false;
                }

                // Validate Email
                let email = $('#email').val().trim();
                let emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (email === '') {
                    $('#email').addClass('is-invalid');
                    $('.email-error').removeClass('d-none').text('Please enter your email address');
                    isValid = false;
                } else if (!emailRegex.test(email)) {
                    $('#email').addClass('is-invalid');
                    $('.email-error').removeClass('d-none').text('Please enter a valid email address');
                    isValid = false;
                }

                // Validate Password
                let password = $('#password').val();
                if (password === '') {
                    $('#password').addClass('is-invalid');
                    $('.password-error').removeClass('d-none').text('Please create a password');
                    isValid = false;
                } else if (password.length < 8) {
                    $('#password').addClass('is-invalid');
                    $('.password-error').removeClass('d-none').text(
                        'Password must be at least 8 characters');
                    isValid = false;
                }

                // Validate Password Confirmation
                let confirmPassword = $('#password_confirmation').val();
                if (confirmPassword === '') {
                    $('#password_confirmation').addClass('is-invalid');
                    $('.confirm-password-error').removeClass('d-none').text('Please confirm your password');
                    isValid = false;
                } else if (password !== confirmPassword) {
                    $('#password_confirmation').addClass('is-invalid');
                    $('.confirm-password-error').removeClass('d-none').text(
                        'Password confirmation does not match');
                    isValid = false;
                }

                // Validate Shop Name
                let shopName = $('#shop_name').val().trim();
                if (shopName === '') {
                    $('#shop_name').addClass('is-invalid');
                    $('.shop-name-error').removeClass('d-none').text('Please enter your shop name');
                    isValid = false;
                }

                // Validate Terms
                if (!$('#terms').is(':checked')) {
                    $('#terms').addClass('is-invalid');
                    $('.terms-error').removeClass('d-none').text(
                        'You must agree to the terms and conditions');
                    isValid = false;
                }

                // If not valid, prevent form submission and scroll to first error
                if (!isValid) {
                    e.preventDefault();
                    let firstError = $('.is-invalid:first');
                    if (firstError.length) {
                        $('html, body').animate({
                            scrollTop: firstError.offset().top - 100
                        }, 500);
                        firstError.focus();
                    }
                    return false;
                }
            });
        });
