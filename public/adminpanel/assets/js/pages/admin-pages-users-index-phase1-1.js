const phase1Data = document.getElementById("phase1-4ca17e0b7145").dataset;

        $(document).ready(function() {
            const searchForm = document.getElementById('searchForm');
            let searchTimer;
            document.addEventListener("phase1:refresh-list", () => window.PanelPhase1.refresh());
            function loadUsers() {
                const url = new URL(searchForm.action, location.href);
                for (const [key,value] of new FormData(searchForm)) if(value) url.searchParams.set(key,value);
                window.PanelPhase1.refresh(url.href);
            }
            searchForm.addEventListener('submit', e => { e.preventDefault(); clearTimeout(searchTimer); loadUsers(); });
            $(document).on('click','#paginationContainer a',function(e){e.preventDefault();window.PanelPhase1.refresh(this.href);});
            $('#searchInput').on('input',()=>{clearTimeout(searchTimer);searchTimer=setTimeout(loadUsers,400);});
            
            $('#searchInput').on('input', function () {
                $('#clearSearch').toggle(this.value !== '');
            });
            $('#clearSearch').on('click', function () {
                $('#searchInput').val('');
                searchForm.requestSubmit();
            });
            $('[data-user-role]').on('click', function () {
                $('#roleFilter').val(this.getAttribute('data-user-role'));
                searchForm.requestSubmit();
            });
            $('[data-user-status]').on('click', function () {
                $('#statusFilter').val(this.getAttribute('data-user-status'));
                searchForm.requestSubmit();
            });

            // Select All Checkbox
            $(document).on('change', '#selectAll', function() {
                $('.user-checkbox:not(:disabled)').prop('checked', $(this).prop('checked'));
                updateBulkActionButtons();
            });

            // Individual checkbox change
            $(document).on('change', '.user-checkbox', function() {
                let allChecked = $('.user-checkbox:not(:disabled):checked').length === $('.user-checkbox:not(:disabled)').length;
                $('#selectAll').prop('checked', allChecked);
                updateBulkActionButtons();
            });

            // Update bulk action buttons state
            function updateBulkActionButtons() {
                let selectedCount = $('.user-checkbox:not(:disabled):checked').length;
                if (selectedCount > 0) {
                    $('button[onclick^="bulkAction("]').prop('disabled', false);
                } else {
                    $('button[onclick^="bulkAction("]').prop('disabled', true);
                }
            }

            // Initialize
            updateBulkActionButtons();
            $('[data-bs-toggle="tooltip"]').tooltip();
        });

        // ========== USER ACTIONS ==========

        // Delete User
        function confirmDelete(userId, userName) {
            Swal.fire({
                title: 'Delete User',
                text: `Are you sure you want to delete "${userName}"? This action cannot be undone!`,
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
                    form.attr('action', (phase1Data.v0 + '/') + userId);
                    window.PanelPhase1.submit(form[0]);
                }
            });
        }

        // Activate User
        function confirmActivate(userId, userName) {
            Swal.fire({
                title: 'Activate User',
                text: `Are you sure you want to activate "${userName}"? They will be able to login.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, activate!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = $('#statusForm');
                    form.attr('action', (phase1Data.v1 + '/') + userId + '/activate');
                    window.PanelPhase1.submit(form[0]);
                }
            });
        }

        // Deactivate User
        function confirmDeactivate(userId, userName) {
            Swal.fire({
                title: 'Deactivate User',
                text: `Are you sure you want to deactivate "${userName}"? They will not be able to login.`,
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
                    form.attr('action', (phase1Data.v2 + '/') + userId + '/deactivate');
                    window.PanelPhase1.submit(form[0]);
                }
            });
        }

        // Impersonate User
        function impersonateUser(userId, userName) {
            Swal.fire({
                title: 'Impersonate User',
                text: `You are about to login as ${userName}. You can revert back from the user dashboard.`,
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, login!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = (phase1Data.v3 + '/') + userId;
                }
            });
        }

        // Bulk Action
        function bulkAction(action) {
            let selectedUsers = [];
            $('.user-checkbox:not(:disabled):checked').each(function() {
                let userId = $(this).val();
                let userName = $(this).closest('tr').find('.fw-semibold').first().text() || 'User';
                selectedUsers.push({
                    id: userId,
                    name: userName
                });
            });

            if (selectedUsers.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Selection',
                    text: 'Please select at least one user.',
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

            let userNames = selectedUsers.map(u => u.name).join(', ');
            let message = `Are you sure you want to ${actionText} ${selectedUsers.length} selected user(s)?`;
            if (action === 'delete') {
                message =
                    `Are you sure you want to ${actionText} ${selectedUsers.length} selected user(s)? This action cannot be undone!`;
            }

            Swal.fire({
                title: `${actionText.charAt(0).toUpperCase() + actionText.slice(1)} Users`,
                html: `${message}<br><br><strong>Selected users:</strong><br>${userNames}`,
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
                        text: `Please wait while we ${actionText} ${selectedUsers.length} user(s)`,
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $('#bulkAction').val(action);
                    $('#bulkUserIds').val(JSON.stringify(selectedUsers.map(u => u.id)));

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
    