const phase1Data = document.getElementById("phase1-1f9e27d2259b").dataset;

        $(document).ready(function() {
            let currentFilters = {
                search: (phase1Data.v0),
                status: (phase1Data.v1),
                approval_status: (phase1Data.v2),
                type: (phase1Data.v3),
                group_id: (phase1Data.v4),
                is_filterable: (phase1Data.v5),
                is_required: (phase1Data.v6),
                sort_by: (phase1Data.v7),
                page: 1
            };

            document.addEventListener("phase1:refresh-list", loadAttributes);
            function loadAttributes() {
                $.ajax({
                    url: (phase1Data.v8),
                    type: 'GET',
                    data: currentFilters,
                    beforeSend: function() {
                        $('#attributesTableContainer').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>');
                        $('#paginationContainer').html('');
                    },
                    success: function(response) {
                        $('#attributesTableContainer').html(response.table);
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
                            $('.attribute-checkbox').prop('checked', $(this).prop('checked'));
                        });
                        $('.attribute-checkbox').off('change').on('change', function() {
                            let allChecked = $('.attribute-checkbox:checked').length === $('.attribute-checkbox').length;
                            $('#selectAll').prop('checked', allChecked);
                        });
                        $('.toggle-status').off('change').on('change', function() {
                            toggleStatus($(this).data('id'), this);
                        });
                    },
                    error: function() {
                        $('#attributesTableContainer').html('<div class="alert alert-danger">Error loading attributes</div>');
                    }
                });
            }

            function updateStatistics(statistics) {
                $('.bg-primary .h2').text(statistics.total || 0);
                $('.bg-success .h2').text(statistics.active || 0);
                $('.bg-info .h2').text(statistics.filterable || 0);
                $('.bg-warning .h2').text(statistics.pending || 0);
                $('.bg-danger .h2').text(statistics.required || 0);
                $('.bg-secondary .h2').text(statistics.rejected || 0);
            }

            $('#searchBtn').on('click', function() {
                currentFilters.search = $('#searchInput').val();
                currentFilters.page = 1;
                loadAttributes();
                $('#clearSearch').toggle(currentFilters.search !== '');
            });

            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) $('#searchBtn').click();
            });

            $('#clearSearch').on('click', function() {
                $('#searchInput').val('');
                currentFilters.search = '';
                currentFilters.page = 1;
                loadAttributes();
                $(this).hide();
            });

            $('#statusFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.status = $(this).data('status');
                currentFilters.page = 1;
                loadAttributes();
            });

            $('#approvalFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.approval_status = $(this).data('approval');
                currentFilters.page = 1;
                loadAttributes();
            });

            $('#typeFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.type = $(this).data('type');
                currentFilters.page = 1;
                loadAttributes();
            });

            $('#groupFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.group_id = $(this).data('group');
                currentFilters.page = 1;
                loadAttributes();
            });

            $('#filterableFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.is_filterable = $(this).data('filterable');
                currentFilters.page = 1;
                loadAttributes();
            });

            $('#requiredFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.is_required = $(this).data('required');
                currentFilters.page = 1;
                loadAttributes();
            });

            $('#sortFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                currentFilters.sort_by = $(this).data('sort');
                currentFilters.page = 1;
                loadAttributes();
            });

            $(document).on('click', '.pagination a', function(e) {
                e.preventDefault();
                let page = $(this).attr('href').split('page=')[1];
                if (page) {
                    currentFilters.page = page;
                    loadAttributes();
                }
            });

            if ($('#searchInput').val()) $('#clearSearch').show();
        });

        function toggleStatus(attributeId, element) {
            let isChecked = $(element).prop('checked');
            $.ajax({
                url: (phase1Data.v9 + '/') + attributeId + '/toggle-status',
                type: 'POST',
                data: { _token: (phase1Data.v10) },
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

        function confirmDelete(attributeId, attributeName) {
            Swal.fire({
                title: 'Delete Attribute?',
                text: `Are you sure you want to delete "${attributeName}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = $('#deleteForm');
                    form.attr('action', (phase1Data.v11 + '/') + attributeId);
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
            let selectedAttributes = [];
            $('.attribute-checkbox:checked').each(function() { selectedAttributes.push($(this).val()); });
            if (selectedAttributes.length === 0) {
                Swal.fire({ icon: 'warning', title: 'No Selection', text: 'Please select at least one attribute.', confirmButtonColor: '#6c757d' });
                return;
            }
            let actionText = '', confirmColor = '#28a745';
            switch (action) {
                case 'activate': actionText = 'activate'; break;
                case 'deactivate': actionText = 'deactivate'; break;
                case 'feature': actionText = 'mark as featured'; break;
                case 'unfeature': actionText = 'remove featured'; break;
                case 'filterable': actionText = 'make filterable'; break;
                case 'unfilterable': actionText = 'make unfilterable'; break;
                case 'approve': actionText = 'approve'; break;
                case 'reject': actionText = 'reject'; confirmColor = '#dc3545'; break;
                case 'delete': actionText = 'delete'; confirmColor = '#d33'; break;
            }
            Swal.fire({
                title: `${actionText.toUpperCase()} Attributes?`,
                text: `Are you sure you want to ${actionText} ${selectedAttributes.length} selected attribute(s)?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: confirmColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Yes, ${actionText} them!`
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#bulkAction').val(action);
                    $('#bulkAttributeIds').val(JSON.stringify(selectedAttributes));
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
    