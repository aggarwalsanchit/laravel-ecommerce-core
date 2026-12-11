const __panelU4_68ab752661e7 = Array.from({length:1}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        const form = document.getElementById('forgotForm');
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
                    '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Sending...';

                return true;
            });

            if (__panelU4_68ab752661e7[0]) {
                button.disabled = false;
                isSubmitting = false;
                const original = button.getAttribute('data-original');
                if (original) {
                    button.innerHTML = original;
                }
            }
        }
    