const phase1Data = document.getElementById("phase1-a54d08da10c4").dataset;

        $(document).ready(function() {
            let formSubmitting = false;
            let choicesInstance = null;

            // Initialize Choices.js for categories
            const element = document.getElementById('choices-multiple-remove-button');
            if (element) {
                choicesInstance = new Choices(element, {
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
            }

            // Live preview
            $('#name, #code').on('input', function() {
                updatePreview();
            });

            function updatePreview() {
                let name = $('#name').val().trim();
                let code = $('#code').val().trim();

                if (name) {
                    $('#previewName').text(name);
                } else {
                    $('#previewName').text('Brand Name');
                }

                if (code) {
                    $('#previewCode').text('Code: ' + code);
                } else {
                    $('#previewCode').text('Code: AUTO-GENERATED');
                }
            }

            // Remove error on input
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
            });

            // Form submission
            $('#brandRequestForm').on('submit', function(e) {
                e.preventDefault();

                if (formSubmitting) return false;

                let isValid = true;
                let nameValue = $('#name').val().trim();
                let reasonValue = $('#reason').val().trim();

                if (!nameValue) {
                    $('#name').addClass('is-invalid');
                    isValid = false;
                }

                if (!reasonValue) {
                    $('#reason').addClass('is-invalid');
                    isValid = false;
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

                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Submitting...');
                btn.prop('disabled', true);

                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: $(this).serialize(),
                    headers: {
                        'X-CSRF-TOKEN': (phase1Data.v0)
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Request Submitted!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href =
                                    (phase1Data.v1);
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message,
                                confirmButtonColor: '#d33'
                            }).then(() => {
                                btn.html(originalText);
                                btn.prop('disabled', false);
                                formSubmitting = false;
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Something went wrong. Please try again.';
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            let errors = xhr.responseJSON.errors;
                            let firstError = Object.values(errors)[0];
                            errorMsg = Array.isArray(firstError) ? firstError[0] : firstError;

                            $.each(errors, function(field, messages) {
                                $('#' + field).addClass('is-invalid');
                            });
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: errorMsg,
                            confirmButtonColor: '#d33'
                        }).then(() => {
                            btn.html(originalText);
                            btn.prop('disabled', false);
                            formSubmitting = false;
                        });
                    }
                });
            });

            // Initial preview
            updatePreview();
        });
    