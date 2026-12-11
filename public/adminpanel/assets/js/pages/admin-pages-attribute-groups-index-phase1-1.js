const phase1Data = document.getElementById("phase1-86967550bdbe").dataset;

        $(document).ready(function() {
            let currentFilters = {
                search: (phase1Data.v0),
                status: (phase1Data.v1),
                approval_status: (phase1Data.v2),
                sort_by: (phase1Data.v3),
                page: 1
            };

            document.addEventListener("phase1:refresh-list", loadGroups);
            function loadGroups() {
                $.ajax({
                    url: (phase1Data.v4),
                    type: 'GET',
                    data: currentFilters,
                    beforeSend: function() {
                        $('#groupsTableContainer').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>');
                        $('#paginationContainer').html('');
                    },
                    success: function(response) {
                        $('#groupsTableContainer').html(response.table);
                        $('#paginationContainer').html(response.pagination);
                        if (response.statistics) updateStatistics(response.statistics);
                        let url = new URL(window.location);
                        Object.keys(currentFilters).forEach(key => {
                            if (currentFilters[key]) url.searchParams.set(key, currentFilters[key]);
                            else url.searchParams.delete(key);
                        });
                        window.history.pushState({}, '', url);
                        $('[data-bs-toggle="tooltip"]').tooltip();
                        $('#selectAll').off('change').on('change', function() {
                            $('.group-checkbox').prop('checked', $(this).prop('checked'));
                        });
                        $('.group-checkbox').off('change').on('change', function() {
                            let allChecked = $('.group-checkbox:checked').length === $('.group-checkbox').length;
                            $('#selectAll').prop('checked', allChecked);
                        });
                        $('.toggle-status').off('change').on('change', function() {
                            toggleStatus($(this).data('id'), this);
                        });
                    },
                    error: function() {
                        $('#groupsTableContainer').html('<div class="alert alert-danger">Error loading groups</div>');
                    }
                });
            }

            function updateStatistics(statistics) {
                $('.bg-primary .h2').text(statistics.total || 0);
                $('.bg-success .h2').text(statistics.active || 0);
                $('.bg-info .h2').text(statistics.with_attributes || 0);
                $('.bg-warning .h2').text(statistics.pending || 0);
            }

            $('#searchBtn').on('click', function() {
                currentFilters.search = $('#searchInput').val();
                currentFilters.page = 1;
                loadGroups();
                $('#clearSearch').toggle(currentFilters.search !== '');
            });

            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) $('#searchBtn').click();
            });

            $('#clearSearch').on('click', function() {
                $('#searchInput').val('');
                currentFilters.search = '';
                currentFilters.page = 1;
                loadGroups();
                $(this).hide();
            });

            $('#statusFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.status = $(this).data('status');
                currentFilters.page = 1;
                loadGroups();
            });

            $('#approvalFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.approval_status = $(this).data('approval');
                currentFilters.page = 1;
                loadGroups();
            });

            $('#sortFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.sort_by = $(this).data('sort');
                currentFilters.page = 1;
                loadGroups();
            });

            $(document).on('click', '.pagination a', function(e) {
                e.preventDefault();
                let page = $(this).attr('href').split('page=')[1];
                if (page) {
                    currentFilters.page = page;
                    loadGroups();
                }
            });

            if ($('#searchInput').val()) $('#clearSearch').show();
        });

        function toggleStatus(groupId, element) {
            let isChecked = $(element).prop('checked');
            $.ajax({
                url: (phase1Data.v5 + '/') + groupId + '/toggle-status',
                type: 'POST',
                data: { _token: (phase1Data.v6) },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({ icon: 'success', title: 'Updated!', text: response.message, timer: 1500, showConfirmButton: false });
                    }
                },
                error: function() {
                    $(element).prop('checked', !isChecked);
                    Swal.fire({ icon: 'error', title: 'Error!', text: 'Failed to update status.', confirmButtonColor: '#d33' });
                }
            });
        }

        function confirmDelete(groupId, groupName) {
            Swal.fire({
                title: 'Delete Group?',
                text: `Are you sure you want to delete "${groupName}"? This will also remove attributes from this group.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = $('#deleteForm');
                    form.attr('action', (phase1Data.v7 + '/') + groupId);
                    $.ajax({
                        url: form.attr('action'),
                        type: 'POST',
                        data: form.serialize(),
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({ icon: 'success', title: 'Deleted!', text: response.message, timer: 1500, showConfirmButton: false }).then(() => document.dispatchEvent(new Event("phase1:refresh-list")));
                            } else {
                                Swal.fire({ icon: 'error', title: 'Cannot Delete!', text: response.message, confirmButtonColor: '#d33' });
                            }
                        }
                    });
                }
            });
        }

        function bulkAction(action) {
            let selectedGroups = [];
            $('.group-checkbox:checked').each(function() { selectedGroups.push($(this).val()); });
            if (selectedGroups.length === 0) {
                Swal.fire({ icon: 'warning', title: 'No Selection', text: 'Please select at least one group.', confirmButtonColor: '#6c757d' });
                return;
            }
            let actionText = '', confirmColor = '#28a745';
            switch (action) {
                case 'activate': actionText = 'activate'; break;
                case 'deactivate': actionText = 'deactivate'; break;
                case 'approve': actionText = 'approve'; break;
                case 'reject': actionText = 'reject'; confirmColor = '#dc3545'; break;
                case 'delete': actionText = 'delete'; confirmColor = '#d33'; break;
            }
            Swal.fire({
                title: `${actionText.toUpperCase()} Groups?`,
                text: `Are you sure you want to ${actionText} ${selectedGroups.length} selected group(s)?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${actionText} them!`
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#bulkAction').val(action);
                    $('#bulkGroupIds').val(JSON.stringify(selectedGroups));
                    $.ajax({
                        url: $('#bulkActionForm').attr('action'),
                        type: 'POST',
                        data: $('#bulkActionForm').serialize(),
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({ icon: 'success', title: 'Success!', text: response.message, timer: 1500, showConfirmButton: false }).then(() => document.dispatchEvent(new Event("phase1:refresh-list")));
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({ icon: 'error', title: 'Error!', text: xhr.responseJSON?.message || 'Failed to process bulk action.', confirmButtonColor: '#d33' });
                        }
                    });
                }
            });
        }
    