const __panelU4_7f32f49ea0ab = Array.from({length:1}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        // Password show/hide toggle
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        if (togglePassword && password) {
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);

                const icon = this.querySelector('i');
                if (icon) {
                    icon.classList.toggle('ti-eye');
                    icon.classList.toggle('ti-eye-off');
                }
            });
        }

        // ========== BUTTON DISABLE ON SUBMIT ==========
        (function() {
            const form = document.getElementById('loginForm');
            const button = document.getElementById('loginBtn');

            if (!form || !button) return;

            let isSubmitting = false;

            form.addEventListener('submit', function(e) {
                // If already submitting, prevent the submission
                if (isSubmitting) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }

                // Mark as submitting
                isSubmitting = true;

                // Disable the button
                button.disabled = true;

                // Save original content
                const originalContent = button.innerHTML;
                button.setAttribute('data-original', originalContent);

                // Change button content to loading state
                button.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Logging in...';

                // Allow the form to submit
                return true;
            });

            // Re-enable button if there are errors (page loads with errors)
            if (__panelU4_7f32f49ea0ab[0]) {
                button.disabled = false;
                isSubmitting = false;
                const original = button.getAttribute('data-original');
                if (original) {
                    button.innerHTML = original;
                } else {
                    button.innerHTML = '<i class="ti ti-login me-1"></i> Login';
                }
            }
        })();
    