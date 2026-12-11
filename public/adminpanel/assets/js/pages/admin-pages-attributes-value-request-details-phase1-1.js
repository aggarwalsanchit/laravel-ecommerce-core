const phase1Data = document.getElementById("phase1-5494a0178d1b").dataset;

function approveValueRequest(requestId) {
    Swal.fire({
        title: 'Approve Value Request?',
        text: 'This will create a new attribute value and make it available to vendors.',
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
                url: (phase1Data.v0 + '/') + requestId + '/approve',
                type: 'POST',
                data: { _token: (phase1Data.v1), admin_notes: result.value },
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

function showRejectModal(requestId, requestValue) {
    Swal.fire({
        title: 'Reject Value Request',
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
                url: (phase1Data.v2 + '/') + requestId + '/reject',
                type: 'POST',
                data: {
                    _token: (phase1Data.v3),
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
