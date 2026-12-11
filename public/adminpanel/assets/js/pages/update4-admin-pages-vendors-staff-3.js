const __panelU4_9c3b1c10dd6f = Array.from({length:11}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            let currentFilters = {
                search: (String(__panelU4_9c3b1c10dd6f[0] ?? '')),
                role: (String(__panelU4_9c3b1c10dd6f[1] ?? '')),
                status: (String(__panelU4_9c3b1c10dd6f[2] ?? '')),
                page: __panelU4_9c3b1c10dd6f[3]
            };

            // Search with debounce
            let searchTimer;
            $('#searchInput').on('keyup', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    currentFilters.search = $(this).val();
                    currentFilters.page = 1;
                    loadStaff();
                }, 500);
            });

            $('#searchForm').on('submit', function(e) {
                e.preventDefault();
                currentFilters.search = $('#searchInput').val();
                currentFilters.page = 1;
                loadStaff();
            });

            $('#clearSearch').on('click', function(e) {
                e.preventDefault();
                $('#searchInput').val('');
                currentFilters.search = '';
                currentFilters.page = 1;
                loadStaff();
            });

            // Role filter
            $('#roleFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let role = $(this).data('role');
                $('#roleFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                let buttonText = $(this).text();
                $('#roleFilter').closest('.btn-group').find('.dropdown-toggle').html(buttonText +
                    ' <i class="ti ti-chevron-down"></i>');
                currentFilters.role = role;
                currentFilters.page = 1;
                loadStaff();
            });

            // Status filter
            $('#statusFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let status = $(this).data('status');
                $('#statusFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                let buttonText = $(this).text();
                $('#statusFilter').closest('.btn-group').find('.dropdown-toggle').html(buttonText +
                    ' <i class="ti ti-chevron-down"></i>');
                currentFilters.status = status;
                currentFilters.page = 1;
                loadStaff();
            });

            function loadStaff() {
                $.ajax({
                    url: (String(__panelU4_9c3b1c10dd6f[4] ?? '')),
                    type: 'GET',
                    data: currentFilters,
                    beforeSend: function() {
                        $('#staffTableContainer').html(
                            '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>'
                        );
                    },
                    success: function(response) {
                        $('#staffTableContainer').html(response.table);
                        $('#paginationContainer').html(response.pagination);
                        $('[data-bs-toggle="tooltip"]').tooltip();
                        let url = new URL(window.location);
                        url.searchParams.set('search', currentFilters.search || '');
                        url.searchParams.set('role', currentFilters.role || '');
                        url.searchParams.set('status', currentFilters.status || '');
                        url.searchParams.set('page', currentFilters.page);
                        window.history.pushState({}, '', url);
                    },
                    error: function(xhr) {
                        console.error('Error loading staff:', xhr);
                        $('#staffTableContainer').html(
                            '<div class="alert alert-danger">Error loading staff. Please try again.</div>'
                        );
                    }
                });
            }

            // Select All Checkbox
            $(document).on('change', '#selectAll', function() {
                $('.staff-checkbox').prop('checked', $(this).prop('checked'));
                updateBulkActionButtons();
            });

            $(document).on('change', '.staff-checkbox', function() {
                let allChecked = $('.staff-checkbox:checked').length === $('.staff-checkbox').length;
                $('#selectAll').prop('checked', allChecked);
                updateBulkActionButtons();
            });

            function updateBulkActionButtons() {
                let selectedCount = $('.staff-checkbox:checked').length;
                if (selectedCount > 0) {
                    $('.btn-outline-success, .btn-outline-warning, .btn-outline-danger').prop('disabled', false);
                } else {
                    $('.btn-outline-success, .btn-outline-warning, .btn-outline-danger').prop('disabled', true);
                }
            }

            updateBulkActionButtons();
            $('[data-bs-toggle="tooltip"]').tooltip();
        });

        // View Staff Details
        function viewStaff(staffId, staffName) {
            Swal.fire({
                title: 'Staff Details',
                text: `Viewing details of ${staffName}`,
                icon: 'info',
                confirmButtonText: 'OK'
            });
            // You can redirect to a show page or open a modal
            // window.location.href = '__panelU4_9c3b1c10dd6f[5]/' + staffId;
        }

        // Activate Staff
        function activateStaff(staffId, staffName) {
            Swal.fire({
                title: 'Activate Staff',
                text: `Are you sure you want to activate "${staffName}"?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, activate!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Processing...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    $.ajax({
                        url: (String(__panelU4_9c3b1c10dd6f[6] ?? '') + '/') + staffId + '/activate',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_9c3b1c10dd6f[7] ?? ''))
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Activated!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: response.message
                                });
                            }
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Something went wrong.'
                            });
                        }
                    });
                }
            });
        }

        // Deactivate Staff
        function deactivateStaff(staffId, staffName) {
            Swal.fire({
                title: 'Deactivate Staff',
                text: `Are you sure you want to deactivate "${staffName}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, deactivate!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Processing...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    $.ajax({
                        url: (String(__panelU4_9c3b1c10dd6f[8] ?? '') + '/') + staffId + '/deactivate',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_9c3b1c10dd6f[9] ?? ''))
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deactivated!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: response.message
                                });
                            }
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Something went wrong.'
                            });
                        }
                    });
                }
            });
        }

        // Delete Staff
        function deleteStaff(staffId, staffName) {
            Swal.fire({
                title: 'Delete Staff',
                text: `Are you sure you want to delete "${staffName}"? This action cannot be undone!`,
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = $('#deleteForm');
                    form.attr('action', (String(__panelU4_9c3b1c10dd6f[10] ?? '') + '/') + staffId);
                    form.submit();
                }
            });
        }

        // Bulk Action
        function bulkAction(action) {
            let selectedStaff = [];
            $('.staff-checkbox:checked').each(function() {
                let staffId = $(this).val();
                let staffName = $(this).closest('tr').find('.fw-semibold').first().text() || 'Staff';
                selectedStaff.push({
                    id: staffId,
                    name: staffName
                });
            });

            if (selectedStaff.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Selection',
                    text: 'Please select at least one staff member.',
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
                return;
            }

            let actionText = '',
                actionColor = '',
                icon = '',
                confirmText = '';
            switch (action) {
                case 'activate':
                    actionText = 'activate';
                    actionColor = '#198754';
                    icon = 'question';
                    confirmText = 'Yes, activate them!';
                    break;
                case 'deactivate':
                    actionText = 'deactivate';
                    actionColor = '#ffc107';
                    icon = 'warning';
                    confirmText = 'Yes, deactivate them!';
                    break;
                case 'delete':
                    actionText = 'delete';
                    actionColor = '#d33';
                    icon = 'error';
                    confirmText = 'Yes, delete them!';
                    break;
            }

            let staffNames = selectedStaff.map(s => s.name).join(', ');
            let message = `Are you sure you want to ${actionText} ${selectedStaff.length} selected staff member(s)?`;
            if (action === 'delete') message =
                `Are you sure you want to ${actionText} ${selectedStaff.length} selected staff member(s)? This action cannot be undone!`;

            Swal.fire({
                title: `${actionText.charAt(0).toUpperCase() + actionText.slice(1)} Staff`,
                html: `${message}<br><br><strong>Selected staff:</strong><br>${staffNames}`,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: actionColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmText,
                cancelButtonText: 'Cancel',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Processing...',
                        text: `Please wait while we ${actionText} ${selectedStaff.length} staff member(s)`,
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    $('#bulkAction').val(action);
                    $('#bulkStaffIds').val(JSON.stringify(selectedStaff.map(s => s.id)));
                    $.ajax({
                        url: $('#bulkActionForm').attr('action'),
                        type: 'POST',
                        data: $('#bulkActionForm').serialize(),
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message || 'Something went wrong.'
                            });
                        }
                    });
                }
            });
        }
    