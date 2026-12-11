const phase1Data = document.getElementById("phase1-645072bb4ed4").dataset;

$(document).ready(function() {
    // Search functionality
    $('#searchBtn').on('click', function() {
        let search = $('#searchInput').val();
        let status = (phase1Data.v0);
        let type = $('#typeFilter .dropdown-item.active').data('type') || '';
        window.location.href = (phase1Data.v1 + '?search=') + search + '&status=' + status + '&type=' + type;
    });

    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) {
            $('#searchBtn').click();
        }
    });

    $('#clearSearch').on('click', function() {
        let status = (phase1Data.v2);
        window.location.href = (phase1Data.v3 + '?status=') + status;
    });

    if ($('#searchInput').val()) {
        $('#clearSearch').show();
    }

    // Status filter
    $('#statusFilter .dropdown-item').on('click', function(e) {
        e.preventDefault();
        let status = $(this).data('status');
        let search = $('#searchInput').val();
        window.location.href = (phase1Data.v4 + '?status=') + status + '&search=' + search;
    });

    // Type filter
    $('#typeFilter .dropdown-item').on('click', function(e) {
        e.preventDefault();
        let type = $(this).data('type');
        let status = (phase1Data.v5);
        let search = $('#searchInput').val();
        $('#typeFilter .dropdown-item').removeClass('active');
        $(this).addClass('active');
        window.location.href = (phase1Data.v6 + '?type=') + type + '&status=' + status + '&search=' + search;
    });

    // Select All
    $('#selectAll').on('change', function() {
        $('.request-checkbox').prop('checked', $(this).prop('checked'));
    });

    $('.request-checkbox').on('change', function() {
        let allChecked = $('.request-checkbox:checked').length === $('.request-checkbox').length;
        $('#selectAll').prop('checked', allChecked);
    });
});

function approveRequest(requestId) {
    Swal.fire({
        title: 'Approve Attribute Request?',
        text: 'This will create a new attribute and make it available to vendors.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        input: 'textarea',
        inputLabel: 'Approval note (required)',
        inputValidator: value => !value || !value.trim() ? 'Please enter a note' : value.trim().length > 500 ? 'Maximum 500 characters' : undefined,
        confirmButtonText: 'Yes, approve it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: (phase1Data.v7 + '/') + requestId + '/approve',
                type: 'POST',
                data: { _token: (phase1Data.v8), admin_notes: result.value },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Approved!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr.responseJSON?.message || 'Failed to approve request.',
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }
    });
}

function showRejectModal(requestId, requestName) {
    Swal.fire({
        title: 'Reject Attribute Request',
        input: 'textarea',
        inputLabel: 'Rejection note (required)',
        inputValidator: value => !value || !value.trim() ? 'Please enter a note' : value.trim().length > 500 ? 'Maximum 500 characters' : undefined,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, reject it!',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: (phase1Data.v9 + '/') + requestId + '/reject',
                type: 'POST',
                data: {
                    _token: (phase1Data.v10),
                    rejection_reason: result.value.trim(), admin_notes: result.value.trim()
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Rejected!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr.responseJSON?.message || 'Failed to reject request.',
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }
    });
}

function deleteRequest(requestId, requestName) {
    Swal.fire({
        title: 'Delete Request?',
        text: `Are you sure you want to delete the request for "this request"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: (phase1Data.v11 + '/') + requestId,
                type: 'DELETE',
                data: { _token: (phase1Data.v12) },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr.responseJSON?.message || 'Failed to delete request.',
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }
    });
}

function bulkRequestAction(action) {
    let selectedRequests = [];
    $('.request-checkbox:checked').each(function() {
        selectedRequests.push($(this).val());
    });

    if (selectedRequests.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'No Selection',
            text: 'Please select at least one request.',
            confirmButtonColor: '#6c757d'
        });
        return;
    }

    let actionText = '';
    let confirmColor = '#28a745';

    switch (action) {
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
        title: `${actionText.toUpperCase()} Requests?`,
        text: `Are you sure you want to ${actionText} ${selectedRequests.length} selected request(s)?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: confirmColor,
        cancelButtonColor: '#6c757d',
        input: action === 'delete' ? undefined : 'textarea',
        inputLabel: 'Review note (required)',
        inputValidator: value => action !== 'delete' && (!value || !value.trim() || value.trim().length > 500) ? 'Enter a note of 1–500 characters' : undefined,
        confirmButtonText: `Yes, ${actionText} them!`
    }).then((result) => {
        if (result.isConfirmed) {
            $('#bulkAction').val(action);
            $('#bulkRequestIds').val(JSON.stringify(selectedRequests));
            
            $.ajax({
                url: $('#bulkRequestForm').attr('action'),
                type: 'POST',
                data: $('#bulkRequestForm').serialize() + '&admin_notes=' + encodeURIComponent(action === 'delete' ? '' : result.value.trim()) + '&rejection_reason=' + encodeURIComponent(action === 'reject' ? result.value.trim() : ''),
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr.responseJSON?.message || 'Failed to process bulk action.',
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }
    });
}
