const __panelU4_b478420f6b45 = Array.from({length:1}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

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

        // Button disable on submit
        const form = document.getElementById('resetForm');
        const button = document.getElementById('submitBtn');

        if (form && button) {
            let isSubmitting = false;

            form.addEventListener('submit', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    return false;
                }

                isSubmitting = true;
                button.disabled = true;
                const originalContent = button.innerHTML;
                button.setAttribute('data-original', originalContent);
                button.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Resetting...';

                return true;
            });

            if (__panelU4_b478420f6b45[0]) {
                button.disabled = false;
                isSubmitting = false;
                const original = button.getAttribute('data-original');
                if (original) {
                    button.innerHTML = original;
                }
            }
        }
    