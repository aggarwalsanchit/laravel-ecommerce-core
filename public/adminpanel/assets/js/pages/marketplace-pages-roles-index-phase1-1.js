const phase1Data = document.getElementById("phase1-cf4085e8bfa3").dataset;

            $(document).ready(function() {
                let currentFilters = {
                    search: (phase1Data.v0),
                    guard: (phase1Data.v1),
                    page: 1
                };

                // Search with debounce
                let searchTimer;
                $('#searchInput').on('keyup', function(e) {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(() => {
                        currentFilters.search = $(this).val();
                        currentFilters.page = 1;
                        loadRoles();
                        $('#clearSearch').toggle($(this).val() !== '');
                    }, 500);
                });

                // Clear search
                $('#clearSearch').on('click', function() {
                    $('#searchInput').val('');
                    currentFilters.search = '';
                    currentFilters.page = 1;
                    loadRoles();
                    $(this).hide();
                });

                // Guard filter
                $('#guardFilter .dropdown-item').on('click', function(e) {
                    e.preventDefault();
                    let guard = $(this).data('guard');

                    $('#guardFilter .dropdown-item').removeClass('active');
                    $(this).addClass('active');

                    let buttonText = guard ? guard.toUpperCase() : 'All Guards';
                    $(this).closest('.btn-group').find('.dropdown-toggle').html(buttonText +
                        ' <i class="ti ti-chevron-down"></i>');

                    currentFilters.guard = guard;
                    currentFilters.page = 1;
                    loadRoles();
                });

                // Pagination click handler
                $(document).on('click', '.pagination a', function(e) {
                    e.preventDefault();
                    let page = $(this).attr('href').split('page=')[1];
                    currentFilters.page = page;
                    loadRoles();
                });

                // Load roles via AJAX
                document.addEventListener("phase1:refresh-list", loadRoles);
            function loadRoles() {
                    $.ajax({
                        url: (phase1Data.v2),
                        type: 'GET',
                        data: currentFilters,
                        beforeSend: function() {
                            $('#rolesTableContainer').html(
                                '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>'
                            );
                            $('#paginationContainer').html('');
                        },
                        success: function(response) {
                            $('#rolesTableContainer').html(response.table);
                            $('#paginationContainer').html(response.pagination);

                            // Update URL without reload
                            let url = new URL(window.location);
                            url.searchParams.set('search', currentFilters.search || '');
                            url.searchParams.set('guard', currentFilters.guard || '');
                            url.searchParams.set('page', currentFilters.page);
                            window.history.pushState({}, '', url);

                            // Reinitialize tooltips
                            $('[data-bs-toggle="tooltip"]').tooltip();

                            // Reinitialize select all
                            $('#selectAll').off('change').on('change', function() {
                                $('.role-checkbox').prop('checked', $(this).prop('checked'));
                            });

                            $('.role-checkbox').off('change').on('change', function() {
                                let allChecked = $('.role-checkbox:checked').length === $(
                                    '.role-checkbox').length;
                                $('#selectAll').prop('checked', allChecked);
                            });
                        },
                        error: function() {
                            $('#rolesTableContainer').html(
                                '<div class="alert alert-danger">Error loading roles</div>');
                        }
                    });
                }

                // Select All functionality
                $(document).on('change', '#selectAll', function() {
                    $('.role-checkbox').prop('checked', $(this).prop('checked'));
                });

                $(document).on('change', '.role-checkbox', function() {
                    let allChecked = $('.role-checkbox:checked').length === $('.role-checkbox').length;
                    $('#selectAll').prop('checked', allChecked);
                });

                // Show clear button if search exists
                if ($('#searchInput').val()) {
                    $('#clearSearch').show();
                }
            });

            // Confirm Delete
            function confirmDelete(roleId, roleName) {
                if (roleName === 'Super Admin') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cannot Delete!',
                        text: 'Super Admin role cannot be deleted.',
                        confirmButtonColor: '#d33'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Delete Role?',
                    text: "Are you sure you want to delete this role? This action cannot be undone.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        let form = $('#deleteForm');
                        form.attr('action', (phase1Data.v3 + '/') + roleId);

                        $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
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
                                    text: xhr.responseJSON?.message || 'Failed to delete role.',
                                    confirmButtonColor: '#d33'
                                });
                            }
                        });
                    }
                });
            }

            // Bulk Action
            function bulkAction(action) {
                let selectedRoles = [];
                $('.role-checkbox:checked').each(function() {
                    selectedRoles.push($(this).val());
                });

                if (selectedRoles.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Selection',
                        text: 'Please select at least one role.',
                        confirmButtonColor: '#6c757d'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Delete Roles?',
                    text: `Are you sure you want to delete ${selectedRoles.length} selected role(s)? This action cannot be undone.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete them!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#bulkAction').val(action);
                        $('#bulkRoleIds').val(JSON.stringify(selectedRoles));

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
                                    text: xhr.responseJSON?.message || 'Failed to delete roles.',
                                    confirmButtonColor: '#d33'
                                });
                            }
                        });
                    }
                });
            }
        