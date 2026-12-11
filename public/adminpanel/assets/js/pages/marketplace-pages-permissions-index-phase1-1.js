const phase1Data = document.getElementById("phase1-622b0ff8a82f").dataset;

            $(document).ready(function() {
                let currentFilters = {
                    search: (phase1Data.v0),
                    module: (phase1Data.v1),
                    page: 1
                };

                // Search with debounce
                let searchTimer;
                $('#searchInput').on('keyup', function(e) {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => {
                        currentFilters.search = $(this).val();
                        currentFilters.page = 1;
                        loadPermissions();
                        $('#clearSearch').toggle($(this).val() !== '');
                    }, 500);
                });

                // Clear search
                $('#clearSearch').on('click', function() {
                    $('#searchInput').val('');
                    currentFilters.search = '';
                    currentFilters.page = 1;
                    loadPermissions();
                    $(this).hide();
                });

                // Module filter
                $('#moduleFilter .dropdown-item').on('click', function(e) {
                    e.preventDefault();
                    let module = $(this).data('module');

                    $('#moduleFilter .dropdown-item').removeClass('active');
                    $(this).addClass('active');

                    let buttonText = module ? module.toUpperCase() : 'All Modules';
                    $(this).closest('.btn-group').find('.dropdown-toggle').html(buttonText +
                        ' <i class="ti ti-chevron-down"></i>');

                    currentFilters.module = module;
                    currentFilters.page = 1;
                    loadPermissions();
                });

                // Pagination click handler
                $(document).on('click', '.pagination a', function(e) {
                    e.preventDefault();
                    let page = $(this).attr('href').split('page=')[1];
                    currentFilters.page = page;
                    loadPermissions();
                });

                // Load permissions via AJAX
                document.addEventListener("phase1:refresh-list", loadPermissions);
            function loadPermissions() {
                    $.ajax({
                        url: (phase1Data.v2),
                        type: 'GET',
                        data: currentFilters,
                        beforeSend: function() {
                            $('#permissionsTableContainer').html(
                                '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>'
                            );
                            $('#paginationContainer').html('');
                        },
                        success: function(response) {
                            $('#permissionsTableContainer').html(response.table);
                            $('#paginationContainer').html(response.pagination);

                            // Update URL without reload
                            let url = new URL(window.location);
                            url.searchParams.set('search', currentFilters.search || '');
                            url.searchParams.set('module', currentFilters.module || '');
                            url.searchParams.set('page', currentFilters.page);
                            window.history.pushState({}, '', url);

                            // Reinitialize tooltips
                            $('[data-bs-toggle="tooltip"]').tooltip();

                            // Reinitialize select all
                            $('#selectAll').off('change').on('change', function() {
                                $('.permission-checkbox').prop('checked', $(this).prop('checked'));
                            });

                            $('.permission-checkbox').off('change').on('change', function() {
                                let allChecked = $('.permission-checkbox:checked').length === $(
                                    '.permission-checkbox').length;
                                $('#selectAll').prop('checked', allChecked);
                            });
                        },
                        error: function() {
                            $('#permissionsTableContainer').html(
                                '<div class="alert alert-danger">Error loading permissions</div>');
                        }
                    });
                }

                // Select All functionality
                $(document).on('change', '#selectAll', function() {
                    $('.permission-checkbox').prop('checked', $(this).prop('checked'));
                });

                $(document).on('change', '.permission-checkbox', function() {
                    let allChecked = $('.permission-checkbox:checked').length === $('.permission-checkbox')
                        .length;
                    $('#selectAll').prop('checked', allChecked);
                });

                // Show clear button if search exists
                if ($('#searchInput').val()) {
                    $('#clearSearch').show();
                }
            });

            // Confirm Delete
            function confirmDelete(permissionId) {
                Swal.fire({
                    title: 'Delete Permission?',
                    text: "Are you sure you want to delete this permission? This action cannot be undone.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        let form = $('#deleteForm');
                        form.attr('action', (phase1Data.v3 + '/') + permissionId);

                        $.ajax({
                            url: form.attr('action'),
                            type: 'DELETE',
                            data: form.serialize(),
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Deleted!',
                                        text: response.message,
                                        timer: 1500,
                                        showConfirmButton: false
                                    }).then(() => {
                                        document.dispatchEvent(new Event("phase1:refresh-list"));
                                    });
                                }
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: xhr.responseJSON?.message ||
                                        'Failed to delete permission.',
                                    confirmButtonColor: '#d33'
                                });
                            }
                        });
                    }
                });
            }

            // Bulk Action
            function bulkAction(action) {
                let selectedPermissions = [];
                $('.permission-checkbox:checked').each(function() {
                    selectedPermissions.push($(this).val());
                });

                if (selectedPermissions.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Selection',
                        text: 'Please select at least one permission.',
                        confirmButtonColor: '#6c757d'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Delete Permissions?',
                    text: `Are you sure you want to delete ${selectedPermissions.length} selected permission(s)? This action cannot be undone.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete them!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#bulkAction').val(action);
                        $('#bulkPermissionIds').val(JSON.stringify(selectedPermissions));

                        $.ajax({
                            url: $('#bulkActionForm').attr('action'),
                            type: 'POST',
                            data: $('#bulkActionForm').serialize(),
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Deleted!',
                                        text: response.message,
                                        timer: 1500,
                                        showConfirmButton: false
                                    }).then(() => {
                                        document.dispatchEvent(new Event("phase1:refresh-list"));
                                    });
                                }
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: xhr.responseJSON?.message ||
                                        'Failed to delete permissions.',
                                    confirmButtonColor: '#d33'
                                });
                            }
                        });
                    }
                });
            }
        