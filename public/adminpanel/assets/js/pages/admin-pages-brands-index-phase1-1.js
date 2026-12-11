const phase1Data = document.getElementById("phase1-35513f03e034").dataset;

        $(document).ready(function() {
            let currentFilters = {
                search: (phase1Data.v0),
                status: (phase1Data.v1),
                featured: (phase1Data.v2),
                sort_by: (phase1Data.v3),
                sort_order: (phase1Data.v4),
                page: 1
            };

            // Search button click
            $('#searchBtn').on('click', function() {
                currentFilters.search = $('#searchInput').val();
                currentFilters.page = 1;
                loadBrands();
                $('#clearSearch').toggle(currentFilters.search !== '');
            });

            // Search on enter key
            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) {
                    currentFilters.search = $(this).val();
                    currentFilters.page = 1;
                    loadBrands();
                    $('#clearSearch').toggle(currentFilters.search !== '');
                }
            });

            // Clear search
            $('#clearSearch').on('click', function() {
                $('#searchInput').val('');
                currentFilters.search = '';
                currentFilters.page = 1;
                loadBrands();
                $(this).hide();
            });

            // Status filter
            $('#statusFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let status = $(this).data('status');

                $('#statusFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');

                currentFilters.status = status;
                currentFilters.page = 1;
                loadBrands();
            });

            // Featured filter
            $('#featuredFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let featured = $(this).data('featured');

                $('#featuredFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');

                currentFilters.featured = featured;
                currentFilters.page = 1;
                loadBrands();
            });

            // Sort filter
            $('#sortFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let sortBy = $(this).data('sort');

                $('#sortFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');

                currentFilters.sort_by = sortBy;
                currentFilters.page = 1;
                loadBrands();
            });

            // Pagination click handler
            $(document).on('click', '.pagination a', function(e) {
                e.preventDefault();
                let page = $(this).attr('href').split('page=')[1];
                if (page) {
                    currentFilters.page = page;
                    loadBrands();
                }
            });

            // Load brands via AJAX
            document.addEventListener("phase1:refresh-list", loadBrands);
            function loadBrands() {
                $.ajax({
                    url: (phase1Data.v5),
                    type: 'GET',
                    data: currentFilters,
                    beforeSend: function() {
                        $('#brandsTableContainer').html(
                            '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>'
                        );
                        $('#paginationContainer').html('');
                    },
                    success: function(response) {
                        $('#brandsTableContainer').html(response.table);
                        $('#paginationContainer').html(response.pagination);

                        if (response.statistics) {
                            updateStatistics(response.statistics);
                        }

                        let url = new URL(window.location);
                        url.searchParams.set('search', currentFilters.search || '');
                        url.searchParams.set('status', currentFilters.status || '');
                        url.searchParams.set('featured', currentFilters.featured || '');
                        url.searchParams.set('sort_by', currentFilters.sort_by || 'order');
                        url.searchParams.set('page', currentFilters.page);
                        window.history.pushState({}, '', url);

                        $('[data-bs-toggle="tooltip"]').tooltip();

                        $('#selectAll').off('change').on('change', function() {
                            $('.brand-checkbox').prop('checked', $(this).prop('checked'));
                        });

                        $('.brand-checkbox').off('change').on('change', function() {
                            let allChecked = $('.brand-checkbox:checked').length === $(
                                '.brand-checkbox').length;
                            $('#selectAll').prop('checked', allChecked);
                        });
                    },
                    error: function() {
                        $('#brandsTableContainer').html(
                            '<div class="alert alert-danger">Error loading brands</div>');
                    }
                });
            }

            function updateStatistics(statistics) {
                $('.bg-primary .h2').text(statistics.total || 0);
                $('.bg-success .h2').text(statistics.active || 0);
                $('.bg-warning .h2').text(statistics.featured || 0);
                $('.bg-info .h2').text(statistics.total_products || 0);
                $('.bg-secondary .h2').text(statistics.inactive || 0);
                $('.bg-purple .h2').text(statistics.total_views || 0);
                $('.bg-danger .h2').text(statistics.total_orders || 0);
                $('.bg-success:last .h2').text('$' + (statistics.total_revenue || 0).toLocaleString(undefined, {
                    minimumFractionDigits: 2
                }));
            }

            if ($('#searchInput').val()) {
                $('#clearSearch').show();
            }
        });

        // Toggle Brand Status
        function toggleBrandStatus(brandId, action, brandName) {
            let actionText = action === 'activate' ? 'activate' : 'deactivate';
            let confirmColor = action === 'activate' ? '#28a745' : '#dc3545';

            Swal.fire({
                title: `${actionText.toUpperCase()} Brand?`,
                text: `Are you sure you want to ${actionText} "${brandName}"?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${actionText} it!`
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (phase1Data.v6 + '/') + brandId + '/toggle-status',
                        type: 'POST',
                        data: {
                            _token: (phase1Data.v7)
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Updated!',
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
                                text: xhr.responseJSON?.message || 'Failed to update status.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        // Toggle Featured Status
        function toggleFeatured(brandId, brandName) {
            Swal.fire({
                title: 'Toggle Featured Status?',
                text: `Are you sure you want to change featured status for "${brandName}"?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, toggle it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (phase1Data.v8 + '/') + brandId + '/toggle-featured',
                        type: 'POST',
                        data: {
                            _token: (phase1Data.v9)
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Updated!',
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
                                    'Failed to update featured status.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        // Confirm Delete
        function confirmDelete(brandId, brandName) {
            Swal.fire({
                title: 'Delete Brand?',
                text: `Are you sure you want to delete "${brandName}"? This action cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = $('#deleteForm');
                    form.attr('action', (phase1Data.v10 + '/') + brandId);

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
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Cannot Delete!',
                                    text: response.message,
                                    confirmButtonColor: '#d33'
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message || 'Failed to delete brand.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        // Bulk Action
        function bulkAction(action) {
            let selectedBrands = [];
            $('.brand-checkbox:checked').each(function() {
                selectedBrands.push($(this).val());
            });

            if (selectedBrands.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Selection',
                    text: 'Please select at least one brand.',
                    confirmButtonColor: '#6c757d'
                });
                return;
            }

            let actionText = '';
            let confirmColor = '#28a745';

            switch (action) {
                case 'activate':
                    actionText = 'activate';
                    break;
                case 'deactivate':
                    actionText = 'deactivate';
                    break;
                case 'feature':
                    actionText = 'mark as featured';
                    break;
                case 'unfeature':
                    actionText = 'remove featured';
                    break;
                case 'delete':
                    actionText = 'delete';
                    confirmColor = '#d33';
                    break;
            }

            Swal.fire({
                title: `${actionText.toUpperCase()} Brands?`,
                text: `Are you sure you want to ${actionText} ${selectedBrands.length} selected brand(s)?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${actionText} them!`
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#bulkAction').val(action);
                    $('#bulkBrandIds').val(JSON.stringify(selectedBrands));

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
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message ||
                                    'Failed to process bulk action.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }
    