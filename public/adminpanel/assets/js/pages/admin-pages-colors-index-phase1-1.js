const phase1Data = document.getElementById("phase1-64b4efe23fe1").dataset;

        $(document).ready(function() {
            let currentFilters = {
                search: (phase1Data.v0),
                status: (phase1Data.v1),
                approval_status: (phase1Data.v2),
                featured: (phase1Data.v3),
                sort_by: (phase1Data.v4),
                page: 1
            };

            // Search button click
            $('#searchBtn').on('click', function() {
                currentFilters.search = $('#searchInput').val();
                currentFilters.page = 1;
                loadColors();
                $('#clearSearch').toggle(currentFilters.search !== '');
            });

            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) {
                    currentFilters.search = $(this).val();
                    currentFilters.page = 1;
                    loadColors();
                    $('#clearSearch').toggle(currentFilters.search !== '');
                }
            });

            $('#clearSearch').on('click', function() {
                $('#searchInput').val('');
                currentFilters.search = '';
                currentFilters.page = 1;
                loadColors();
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
                loadColors();
            });

            // Approval filter
            $('#approvalFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let approvalStatus = $(this).data('approval');
                $('#approvalFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                currentFilters.approval_status = approvalStatus;
                currentFilters.page = 1;
                loadColors();
            });

            // Featured filter
            $('#featuredFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let featured = $(this).data('featured');
                $('#featuredFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                currentFilters.featured = featured;
                currentFilters.page = 1;
                loadColors();
            });

            // Sort filter
            $('#sortFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let sortBy = $(this).data('sort');
                $('#sortFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                currentFilters.sort_by = sortBy;
                currentFilters.page = 1;
                loadColors();
            });

            // Pagination click handler
            $(document).on('click', '.pagination a', function(e) {
                e.preventDefault();
                let page = $(this).attr('href').split('page=')[1];
                if (page) {
                    currentFilters.page = page;
                    loadColors();
                }
            });

            document.addEventListener("phase1:refresh-list", loadColors);
            function loadColors() {
                $.ajax({
                    url: (phase1Data.v5),
                    type: 'GET',
                    data: currentFilters,
                    beforeSend: function() {
                        $('#colorsTableContainer').html(
                            '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>'
                        );
                        $('#paginationContainer').html('');
                    },
                    success: function(response) {
                        $('#colorsTableContainer').html(response.table);
                        $('#paginationContainer').html(response.pagination);
                        if (response.statistics) {
                            updateStatistics(response.statistics);
                        }
                        let url = new URL(window.location);
                        url.searchParams.set('search', currentFilters.search || '');
                        url.searchParams.set('status', currentFilters.status || '');
                        url.searchParams.set('approval_status', currentFilters.approval_status || '');
                        url.searchParams.set('featured', currentFilters.featured || '');
                        url.searchParams.set('sort_by', currentFilters.sort_by || 'order');
                        url.searchParams.set('page', currentFilters.page);
                        window.history.pushState({}, '', url);
                        $('[data-bs-toggle="tooltip"]').tooltip();
                        $('#selectAll').off('change').on('change', function() {
                            $('.color-checkbox').prop('checked', $(this).prop('checked'));
                        });
                        $('.color-checkbox').off('change').on('change', function() {
                            let allChecked = $('.color-checkbox:checked').length === $(
                                '.color-checkbox').length;
                            $('#selectAll').prop('checked', allChecked);
                        });
                        $('.toggle-status').off('change').on('change', function() {
                            let colorId = $(this).data('id');
                            toggleStatus(colorId, this);
                        });
                    },
                    error: function() {
                        $('#colorsTableContainer').html(
                            '<div class="alert alert-danger">Error loading colors</div>');
                    }
                });
            }

            function updateStatistics(statistics) {
                $('.bg-primary .h2').text(statistics.total || 0);
                $('.bg-success .h2').text(statistics.active || 0);
                $('.bg-warning .h2').text(statistics.featured || 0);
                $('.bg-info .h2').text(statistics.pending || 0);
            }

            if ($('#searchInput').val()) {
                $('#clearSearch').show();
            }
        });

        function toggleStatus(colorId, element) {
            let isChecked = $(element).prop('checked');
            $.ajax({
                url: (phase1Data.v6 + '/') + colorId + '/toggle-status',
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
                        });
                    }
                },
                error: function() {
                    $(element).prop('checked', !isChecked);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to update status.',
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }

        function confirmDelete(colorId) {
            Swal.fire({
                title: 'Delete Color?',
                text: "Are you sure you want to delete this color?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = $('#deleteForm');
                    form.attr('action', (phase1Data.v8 + '/') + colorId);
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
                        }
                    });
                }
            });
        }

        function bulkAction(action) {
            let selectedColors = [];
            $('.color-checkbox:checked').each(function() {
                selectedColors.push($(this).val());
            });
            if (selectedColors.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Selection',
                    text: 'Please select at least one color.',
                    confirmButtonColor: '#6c757d'
                });
                return;
            }
            let actionText = '',
                confirmColor = '#28a745';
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
                case 'popular':
                    actionText = 'mark as popular';
                    break;
                case 'unpopular':
                    actionText = 'remove popular';
                    break;
                case 'approve':
                    actionText = 'approve';
                    break;
                case 'reject':
                    actionText = 'reject';
                    confirmColor = '#dc3545';
                    break;
                case 'delete':
                    actionText = 'delete';
                    confirmColor = '#d33';
                    break;
            }
            Swal.fire({
                title: `${actionText.toUpperCase()} Colors?`,
                text: `Are you sure you want to ${actionText} ${selectedColors.length} selected color(s)?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${actionText} them!`
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#bulkAction').val(action);
                    $('#bulkColorIds').val(JSON.stringify(selectedColors));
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
    