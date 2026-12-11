const __panelU4_bb5b87956c40 = Array.from({length:8}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

    $(document).ready(function() {
        let currentFilters = {
            search: (String(__panelU4_bb5b87956c40[0] ?? '')),
            role: (String(__panelU4_bb5b87956c40[1] ?? '')),
            status: (String(__panelU4_bb5b87956c40[2] ?? '')),
            page: __panelU4_bb5b87956c40[3]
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

        // Prevent form submission
        $('#searchForm').on('submit', function(e) {
            e.preventDefault();
            currentFilters.search = $('#searchInput').val();
            currentFilters.page = 1;
            loadStaff();
        });

        // Clear search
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

        // Load staff via AJAX
        document.addEventListener("phase1:refresh-list", loadStaff);
            function loadStaff() {
            $.ajax({
                url: (String(__panelU4_bb5b87956c40[4] ?? '')),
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

            $('.staff-checkbox:not(:disabled)')
                .prop('checked', $(this).prop('checked'));

            updateBulkActionButtons();
        });

        // Individual checkbox change
        $(document).on('change', '.staff-checkbox', function() {

            let totalSelectable =
                $('.staff-checkbox:not(:disabled)').length;

            let totalSelected =
                $('.staff-checkbox:not(:disabled):checked').length;

            $('#selectAll').prop(
                'checked',
                totalSelectable > 0 &&
                totalSelected === totalSelectable
            );

            updateBulkActionButtons();
        });

        // Update bulk action buttons state
        function updateBulkActionButtons() {
            let selectedCount = $('.staff-checkbox:not(:disabled):checked').length;
            if (selectedCount > 0) {
                $('.btn-outline-success, .btn-outline-warning, .btn-outline-danger').prop('disabled', false);
            } else {
                $('.btn-outline-success, .btn-outline-warning, .btn-outline-danger').prop('disabled', true);
            }
        }

        // Initialize
        updateBulkActionButtons();
        $('[data-bs-toggle="tooltip"]').tooltip();
    });

    // ========== STAFF ACTIONS ==========

    // Delete Staff
    function confirmDelete(staffId, staffName) {
        Swal.fire({
            title: 'Delete Staff',
            text: `Are you sure you want to delete "${staffName}"? This action cannot be undone!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                let form = $('#deleteForm');
                form.attr('action', __panelU4_bb5b87956c40[5] + staffId);
                window.PanelPhase1.submit(form[0]);
            }
        });
    }

    // Activate Staff
    function confirmActivate(staffId, staffName) {
        Swal.fire({
            title: 'Activate Staff',
            text: `Are you sure you want to activate "${staffName}"? They will be able to login.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, activate!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                let form = $('#statusForm');
                form.attr('action', (String(__panelU4_bb5b87956c40[6] ?? '') + '/') + staffId + '/activate');
                window.PanelPhase1.submit(form[0]);
            }
        });
    }

    // Deactivate Staff
    function confirmDeactivate(staffId, staffName) {
        Swal.fire({
            title: 'Deactivate Staff',
            text: `Are you sure you want to deactivate "${staffName}"? They will not be able to login.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, deactivate!',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                let form = $('#statusForm');
                form.attr('action', (String(__panelU4_bb5b87956c40[7] ?? '') + '/') + staffId + '/deactivate');
                window.PanelPhase1.submit(form[0]);
            }
        });
    }

    // Bulk Action
    function bulkAction(action) {
        let selectedStaff = [];
        $('.staff-checkbox:not(:disabled):checked').each(function() {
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

        let actionText = '';
        let actionColor = '';
        let icon = '';
        let confirmText = '';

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
        if (action === 'delete') {
            message =
                `Are you sure you want to ${actionText} ${selectedStaff.length} selected staff member(s)? This action cannot be undone!`;
        }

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
                    didOpen: () => {
                        Swal.showLoading();
                    }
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
                            }).then(() => {
                                document.dispatchEvent(new Event("phase1:refresh-list"));
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'Error processing bulk action'
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON?.message ||
                                'Something went wrong. Please try again.'
                        });
                    }
                });
            }
        });
    }
