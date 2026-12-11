const productListUrl = document.querySelector('[data-update2-product-list]').dataset.update2ProductList;
let productMutationBusy = false;
$(document).ready(function() {
            const query = new URLSearchParams(location.search);
            let currentFilters = Object.fromEntries(['search','status','approval_status','category_id','brand_id','vendor_id','featured'].map(key=>[key,query.get(key)||'']));
            Object.assign(currentFilters,{stock:query.get('stock_status')||query.get('stock')||'',sort_by:query.get('sort_by')||'created_at',sort_order:query.get('sort_order')||'desc',page:query.get('page')||1});
            let pendingRequest = null;

            // Search button click
            $('#searchBtn').on('click', function() {
                currentFilters.search = $('#searchInput').val();
                currentFilters.page = 1;
                loadProducts();
                $('#clearSearch').toggle(currentFilters.search !== '');
            });

            // Search on enter key
            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) {
                    currentFilters.search = $(this).val();
                    currentFilters.page = 1;
                    loadProducts();
                    $('#clearSearch').toggle(currentFilters.search !== '');
                }
            });

            // Clear search
            $('#clearSearch').on('click', function() {
                $('#searchInput').val('');
                currentFilters.search = '';
                currentFilters.page = 1;
                loadProducts();
                $(this).hide();
            });

            // Status filter
            $('#statusFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let status = $(this).data('status');
                currentFilters.status = status;
                currentFilters.page = 1;
                loadProducts();
            });

            // Approval filter
            $('#approvalFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let approvalStatus = $(this).data('approval');
                currentFilters.approval_status = approvalStatus;
                currentFilters.page = 1;
                loadProducts();
            });

            // Stock filter
            $('#stockFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let stock = $(this).data('stock');
                currentFilters.stock = stock;
                currentFilters.page = 1;
                loadProducts();
            });

            // Sort filter
            $('#sortFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let sortBy = $(this).data('sort');
                let sortOrder = $(this).data('order');
                currentFilters.sort_by = sortBy;
                currentFilters.sort_order = sortOrder;
                currentFilters.page = 1;
                loadProducts();
            });

            // Pagination click handler
            $(document).on('click', '#paginationContainer .pagination a', function(e) {
                e.preventDefault();
                let page = new URL(this.href).searchParams.get('page');
                if (page) {
                    currentFilters.page = page;
                    loadProducts();
                }
            });

            // Load products via AJAX
            function loadProducts() {
                if (pendingRequest) pendingRequest.abort();
                pendingRequest = $.ajax({
                    url: productListUrl,
                    type: 'GET',
                    dataType: 'json',
                    cache: false,
                    data: currentFilters,
                    success: function(response) {
                        if (typeof response?.table !== 'string' || typeof response?.pagination !== 'string') { location.reload(); return; }
                        $('#productsTableContainer').html(response.table);
                        $('#paginationContainer').html(response.pagination);

                        if (response.statistics) {
                            updateStatistics(response.statistics);
                        }

                        let url = new URL(window.location);
                        url.searchParams.set('search', currentFilters.search || '');
                        url.searchParams.set('status', currentFilters.status || '');
                        url.searchParams.set('approval_status', currentFilters.approval_status || '');
                        url.searchParams.delete('stock_status');
                        url.searchParams.set('stock', currentFilters.stock || '');
                        url.searchParams.set('sort_by', currentFilters.sort_by || 'created_at');
                        url.searchParams.set('sort_order', currentFilters.sort_order || 'desc');
                        url.searchParams.set('page', currentFilters.page);
                        for(const key of ['category_id','brand_id','vendor_id','featured']) {if(currentFilters[key]) url.searchParams.set(key,currentFilters[key]);else url.searchParams.delete(key);}
                        if (url.href !== location.href) window.history.pushState({}, '', url);

                        $('[data-bs-toggle="tooltip"]').tooltip();

                    },
                    error: function(xhr, status) {
                        if (status !== 'abort') location.reload();
                    },
                    complete: function() { pendingRequest = null; }
                });
            }

            window.update2RefreshProducts = loadProducts;
            function updateStatistics(statistics) {
                $('[data-product-stat]').each(function() {
                    $(this).text(statistics[$(this).data('product-stat')] ?? 0);
                });
            }

            $('#productsTableContainer').on('change', '.toggle-status', function() {
                toggleStatus($(this).data('id'), this);
            });
            $('#productsTableContainer').on('change', '#selectAll', function() {
                $('#productsTableContainer .product-checkbox').prop('checked', this.checked);
            });
            $('#productsTableContainer').on('change', '.product-checkbox', function() {
                const boxes = $('#productsTableContainer .product-checkbox');
                $('#selectAll').prop('checked', boxes.length > 0 && boxes.filter(':checked').length === boxes.length);
            });
            if ($('#searchInput').val()) {
                $('#clearSearch').show();
            }
        });

        function toggleStatus(productId, element) {
            let isChecked = $(element).prop('checked');
            if(productMutationBusy){$(element).prop('checked',!isChecked);return;}
            productMutationBusy=true;
            $(element).prop('disabled', true);

            $.ajax({
                url: (productListUrl + '/') + productId + '/toggle-status',
                type: 'POST',
                data: {
                    _token: document.querySelector('meta[name=csrf-token]').content
                },
                success: function(response) {
                    if (response.success) {
                        $(element).prop('checked', !!response.status);
                        window.update2RefreshProducts();
                        window.PanelNotify?.show('success',response.message||'Product updated.');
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
                },
                complete: function() { productMutationBusy=false; $(element).prop('disabled', false); }
            });
        }

        function confirmDelete(productId, productName) {
            Swal.fire({
                title: 'Delete Product?',
                text: `Are you sure you want to delete "${productName}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    let form = $('#deleteForm');
                    form.attr('action', (productListUrl + '/') + productId);

                    $.ajax({
                        url: form.attr('action'),
                        type: 'POST',
                        data: form.serialize(),
                        success: function(response) {
                            if (response.success) {
                                window.PanelNotify?.show('success',response.message||'Product deleted.');window.update2RefreshProducts();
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
                                text: xhr.responseJSON?.message || 'Failed to delete product.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }