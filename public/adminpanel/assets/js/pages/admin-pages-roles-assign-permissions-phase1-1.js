const phase1Data = document.getElementById("phase1-bdce8bc8bd46").dataset;

        $(document).ready(function() {
            let formSubmitting = false;

            // Set indeterminate state for module checkboxes
            $('.module-checkbox').each(function() {
                let module = $(this).data('module');
                let totalPermissions = $(`.permission-checkbox[data-module="${module}"]`).length;
                let checkedPermissions = $(`.permission-checkbox[data-module="${module}"]:checked`).length;

                if (checkedPermissions > 0 && checkedPermissions < totalPermissions) {
                    $(this).prop('indeterminate', true);
                }
            });

            // Update select all/deselect all button state
            function updateSelectAllState() {
                let totalPermissions = $('.permission-checkbox').length;
                let checkedPermissions = $('.permission-checkbox:checked').length;

                if (checkedPermissions === totalPermissions) {
                    $('#selectAllPermissions').html('<i class="ti ti-checks"></i> All Selected');
                    $('#selectAllPermissions').removeClass('btn-outline-primary').addClass('btn-success');
                } else {
                    $('#selectAllPermissions').html('<i class="ti ti-checks"></i> Select All');
                    $('#selectAllPermissions').removeClass('btn-success').addClass('btn-outline-primary');
                }
            }

            // Select All Permissions
            $('#selectAllPermissions').on('click', function() {
                $('.permission-checkbox').prop('checked', true);
                $('.module-checkbox').prop('checked', true);
                $('.module-checkbox').prop('indeterminate', false);
                updateSelectAllState();
            });

            // Deselect All Permissions
            $('#deselectAllPermissions').on('click', function() {
                $('.permission-checkbox').prop('checked', false);
                $('.module-checkbox').prop('checked', false);
                $('.module-checkbox').prop('indeterminate', false);
                updateSelectAllState();
            });

            // Module checkbox - select/deselect all permissions in module
            $('.module-checkbox').on('change', function() {
                let module = $(this).data('module');
                let isChecked = $(this).prop('checked');
                $(`.permission-checkbox[data-module="${module}"]`).prop('checked', isChecked);
                $(this).prop('indeterminate', false);
                updateSelectAllState();
            });

            // Individual permission checkbox - update module checkbox
            $('.permission-checkbox').on('change', function() {
                let module = $(this).data('module');
                let totalPermissions = $(`.permission-checkbox[data-module="${module}"]`).length;
                let checkedPermissions = $(`.permission-checkbox[data-module="${module}"]:checked`).length;
                let moduleCheckbox = $(`#module_${module.replace(/\s+/g, '-')}`);

                if (checkedPermissions === 0) {
                    moduleCheckbox.prop('checked', false);
                    moduleCheckbox.prop('indeterminate', false);
                } else if (checkedPermissions === totalPermissions) {
                    moduleCheckbox.prop('checked', true);
                    moduleCheckbox.prop('indeterminate', false);
                } else {
                    moduleCheckbox.prop('checked', false);
                    moduleCheckbox.prop('indeterminate', true);
                }

                updateSelectAllState();
            });

            // Form submission
            $('#permissionForm').on('submit', function(e) {
                e.preventDefault();

                if (formSubmitting) return false;

                formSubmitting = true;
                let btn = $('#submitBtn');
                let originalText = btn.html();
                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
                btn.prop('disabled', true);

                $.ajax({
                    url: (phase1Data.v0),
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.href =
                                    (phase1Data.v1);
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = 'Something went wrong. Please try again.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: errorMessage,
                            confirmButtonColor: '#d33'
                        });
                    },
                    complete: function() {
                        formSubmitting = false;
                        btn.html(originalText);
                        btn.prop('disabled', false);
                    }
                });
            });
        });
    