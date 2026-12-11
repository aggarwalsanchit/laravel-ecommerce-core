const __panelU4_f57e74597ed9 = Array.from({length:10}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            let currentFilters = {
                search: (String(__panelU4_f57e74597ed9[0] ?? '')),
                status: (String(__panelU4_f57e74597ed9[1] ?? '')),
                verification: (String(__panelU4_f57e74597ed9[2] ?? '')),
                vendor_type: (String(__panelU4_f57e74597ed9[3] ?? '')),
                ready_for_approve: (String(__panelU4_f57e74597ed9[4] ?? '')),
                page: __panelU4_f57e74597ed9[5]
            };

            // Search with debounce
            let searchTimer;
            $('#searchInput').on('keyup', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    currentFilters.search = $(this).val();
                    currentFilters.page = 1;
                    loadShops();
                }, 500);
            });

            $('#searchForm').on('submit', function(e) {
                e.preventDefault();
                currentFilters.search = $('#searchInput').val();
                currentFilters.page = 1;
                loadShops();
            });

            $('#clearSearch').on('click', function(e) {
                e.preventDefault();
                $('#searchInput').val('');
                currentFilters.search = '';
                currentFilters.page = 1;
                loadShops();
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
                loadShops();
            });

            // Verification filter
            $('#verificationFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let verification = $(this).data('verification');
                $('#verificationFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                let buttonText = $(this).text();
                $('#verificationFilter').closest('.btn-group').find('.dropdown-toggle').html(buttonText +
                    ' <i class="ti ti-chevron-down"></i>');
                currentFilters.verification = verification;
                currentFilters.page = 1;
                loadShops();
            });

            // Vendor type filter
            $('#vendorTypeFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let vendorType = $(this).data('vendor-type');
                $('#vendorTypeFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                let buttonText = $(this).text();
                $('#vendorTypeFilter').closest('.btn-group').find('.dropdown-toggle').html(buttonText +
                    ' <i class="ti ti-chevron-down"></i>');
                currentFilters.vendor_type = vendorType;
                currentFilters.page = 1;
                loadShops();
            });

            // Ready For Approve filter
            $('#readyForApproveFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let readyForApprove = $(this).data('ready-for-approve');
                $('#readyForApproveFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                let buttonText = $(this).text();
                $('#readyForApproveFilter').closest('.btn-group').find('.dropdown-toggle').html(buttonText +
                    ' <i class="ti ti-chevron-down"></i>');
                currentFilters.ready_for_approve = readyForApprove;
                currentFilters.page = 1;
                loadShops();
            });

            function loadShops() {
                $.ajax({
                    url: (String(__panelU4_f57e74597ed9[6] ?? '')),
                    type: 'GET',
                    data: currentFilters,
                    beforeSend: function() {
                        $('#vendorsTableContainer').html(
                            '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>'
                        );
                    },
                    success: function(response) {
                        $('#vendorsTableContainer').html(response.table);
                        $('#paginationContainer').html(response.pagination);
                        $('[data-bs-toggle="tooltip"]').tooltip();
                        let url = new URL(window.location);
                        url.searchParams.set('search', currentFilters.search || '');
                        url.searchParams.set('status', currentFilters.status || '');
                        url.searchParams.set('verification', currentFilters.verification || '');
                        url.searchParams.set('vendor_type', currentFilters.vendor_type || '');
                        url.searchParams.set('ready_for_approve', currentFilters.ready_for_approve ||
                            '');
                        url.searchParams.set('page', currentFilters.page);
                        window.history.pushState({}, '', url);
                    },
                    error: function(xhr) {
                        console.error('Error loading shops:', xhr);
                        $('#vendorsTableContainer').html(
                            '<div class="alert alert-danger">Error loading shops. Please try again.</div>'
                        );
                    }
                });
            }

            // Select All Checkbox
            $(document).on('change', '#selectAll', function() {
                $('.shop-checkbox').prop('checked', $(this).prop('checked'));
            });

            $('[data-bs-toggle="tooltip"]').tooltip();
        });

        // Send Message
        function showMessageModal(shopId, shopName) {
            $('#messageShopId').val(shopId);
            $('#messageModal').modal('show');
        }

        function sendMessage() {
            let shopId = $('#messageShopId').val();
            let type = $('#messageType').val();
            let message = $('#messageText').val();

            if (!message) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Missing Message',
                    text: 'Please enter a message.'
                });
                return;
            }

            Swal.fire({
                title: 'Sending...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: (String(__panelU4_f57e74597ed9[7] ?? '') + '/') + shopId + '/send-message',
                type: 'POST',
                data: {
                    _token: (String(__panelU4_f57e74597ed9[8] ?? '')),
                    type: type,
                    message: message
                },
                success: function(response) {
                    if (response.success) {
                        $('#messageModal').modal('hide');
                        $('#messageText').val('');
                        Swal.fire({
                            icon: 'success',
                            title: 'Sent!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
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

        // Delete Shop
        function confirmDelete(shopId, shopName) {
            Swal.fire({
                title: 'Delete Shop',
                text: `Are you sure you want to delete "${shopName}"? This action cannot be undone!`,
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
                    form.attr('action', (String(__panelU4_f57e74597ed9[9] ?? '') + '/') + shopId);
                    form.submit();
                }
            });
        }
    