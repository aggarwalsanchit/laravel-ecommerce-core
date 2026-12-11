const phase1Data = document.getElementById("phase1-9c444f1670b9").dataset;

$(document).ready(function() {
    let attributeId = Number(phase1Data.v0);
    let currentOrder = [];

    // Initialize Sortable for drag and drop reordering
    const tbody = document.getElementById('values-tbody');
    if (tbody && $('#values-tbody tr').length > 1) {
        new Sortable(tbody, {
            handle: '.drag-handle',
            animation: 150,
            onEnd: function() {
                saveOrder();
            }
        });
    }

    // Save order after drag and drop
    function saveOrder() {
        let orderData = [];
        $('#values-tbody tr').each(function(index) {
            let valueId = $(this).data('id');
            if (valueId) {
                orderData.push({
                    id: valueId,
                    order: index
                });
            }
        });

        if (orderData.length > 0) {
            $.ajax({
                url: (phase1Data.v1),
                type: 'POST',
                data: {
                    _token: (phase1Data.v2),
                    values: orderData
                },
                success: function(response) {
                    if (response.success) {
                        // Update the order attributes
                        orderData.forEach(item => {
                            $(`tr[data-id="${item.id}"]`).attr('data-order', item.order);
                        });
                    }
                }
            });
        }
    }

    // Add Value Modal
    $('#addValueBtn').on('click', function() {
        $('#addValueForm')[0].reset();
        $('#addValueModal').modal('show');
    });

    // Submit Add Value Form
    $('#addValueForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: (phase1Data.v3),
            type: 'POST',
            data: $(this).serialize(),
            headers: { 'X-CSRF-TOKEN': (phase1Data.v4) },
            beforeSend: function() {
                $('#loadingOverlay').show();
            },
            success: function(response) {
                if (response.success) {
                    $('#addValueModal').modal('hide');
                    
                    // Remove no records row if exists
                    if ($('#no-records-row').length) {
                        $('#no-records-row').remove();
                    }
                    
                    // Render persisted values through Blade escaping instead of injecting JSON into HTML.
                    window.location.reload();
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    let errorMsg = Object.values(errors).flat().join('\n');
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: errorMsg,
                        confirmButtonColor: '#d33'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to add value.',
                        confirmButtonColor: '#d33'
                    });
                }
            },
            complete: function() {
                $('#loadingOverlay').hide();
            }
        });
    });

    // Auto-save on input change (debounced)
    const debounceTimers = new WeakMap();
    $(document).on('input', '.value-input, .color-input, [data-field="label"], [data-field="price_adjustment"], [data-field="weight_adjustment"]', function() {
        clearTimeout(debounceTimers.get(this));
        let $this = $(this);
        let valueId = $this.data('id');
        let field = $this.data('field');
        let value = $this.val();
        
        debounceTimers.set(this, setTimeout(function() {
            $.ajax({
                url: (phase1Data.v5 + '/') + valueId,
                type: 'PUT',
                data: {
                    _token: (phase1Data.v6),
                    [field]: value
                },
                success: function(response) {
                    if (response.success) {
                        // Show subtle success indicator
                        $this.css('border-color', '#28a745');
                        setTimeout(() => {
                            $this.css('border-color', '');
                        }, 1000);
                    }
                },
                error: function() {
                    $this.css('border-color', '#dc3545');
                    setTimeout(() => {
                        $this.css('border-color', '');
                    }, 1000);
                }
            });
        }, 500));
    });

    // Toggle status
    $(document).on('change', '.status-toggle', function() {
        let $this = $(this);
        let valueId = $this.data('id');
        let status = $this.prop('checked') ? 1 : 0;
        
        $.ajax({
            url: (phase1Data.v7 + '/') + valueId,
            type: 'PUT',
            data: {
                _token: (phase1Data.v8),
                status: status
            },
            success: function(response) {
                if (response.success) {
                    // Success
                }
            }
        });
    });

    // Set default value
    $(document).on('change', '.default-radio', function() {
        let $this = $(this);
        let valueId = $this.val();
        
        // First, uncheck all others
        $('.default-radio').prop('checked', false);
        $this.prop('checked', true);
        
        $.ajax({
            url: (phase1Data.v9 + '/') + valueId,
            type: 'PUT',
            data: {
                _token: (phase1Data.v10),
                is_default: 1
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Default Set',
                        text: 'Default value updated successfully.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }
        });
    });

    // Delete value
    $(document).on('click', '.delete-value', function() {
        let $this = $(this);
        let valueId = $this.data('id');
        let valueName = $this.data('name');
        
        Swal.fire({
            title: 'Delete Value?',
            text: `Are you sure you want to delete "${valueName}"? This cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: (phase1Data.v11 + '/') + valueId,
                    type: 'DELETE',
                    data: { _token: (phase1Data.v12) },
                    success: function(response) {
                        if (response.success) {
                            $this.closest('tr').remove();
                            
                            if ($('#values-tbody tr').length === 0) {
                                $('#values-tbody').html(`
                                    <tr id="no-records-row">
                                        <td colspan="9" class="text-center py-5">
                                            <i class="ti ti-list-details" style="font-size: 48px; opacity: 0.5;"></i>
                                            <h5 class="mt-3">No Values Added Yet</h5>
                                            <p class="text-muted">Click "Add Value" to create options for this attribute.</p>
                                        </td>
                                    </tr>
                                `);
                            }
                            
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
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
                            text: xhr.responseJSON?.message || 'Failed to delete value.',
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            }
        });
    });
});
