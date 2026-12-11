const __panelU4_1fcfa2a333a7 = Array.from({length:7}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        function approveColor(colorId) {
            Swal.fire({
                title: 'Approve Color?',
                text: 'Are you sure you want to approve this color?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, approve it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (String(__panelU4_1fcfa2a333a7[0] ?? '') + '/') + colorId + '/approve',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_1fcfa2a333a7[1] ?? ''))
                        },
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
                                text: xhr.responseJSON?.message || 'Failed to approve color.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        function showRejectModal(colorId, colorName) {
            Swal.fire({
                title: 'Reject Color',
                html: `
                    <p>Are you sure you want to reject <strong>"${colorName}"</strong>?</p>
                    <textarea id="rejectionReason" class="swal2-textarea" placeholder="Please provide a rejection reason..." rows="3"></textarea>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, reject it!',
                preConfirm: () => {
                    const reason = document.getElementById('rejectionReason').value;
                    if (!reason) {
                        Swal.showValidationMessage('Please provide a rejection reason');
                        return false;
                    }
                    return {
                        reason: reason
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (String(__panelU4_1fcfa2a333a7[2] ?? '') + '/') + colorId + '/reject',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_1fcfa2a333a7[3] ?? '')),
                            rejection_reason: result.value.reason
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
                                text: xhr.responseJSON?.message || 'Failed to reject color.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        function approveAllPending() {
            let pendingIds = __panelU4_1fcfa2a333a7[4];

            if (pendingIds.length === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'No Pending Colors',
                    text: 'There are no pending colors to approve.',
                    confirmButtonColor: '#6c757d'
                });
                return;
            }

            Swal.fire({
                title: 'Approve All Pending?',
                text: `Are you sure you want to approve ${pendingIds.length} pending color(s)?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, approve all!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (String(__panelU4_1fcfa2a333a7[5] ?? '')),
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_1fcfa2a333a7[6] ?? '')),
                            action: 'approve',
                            color_ids: JSON.stringify(pendingIds)
                        },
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
                                text: xhr.responseJSON?.message || 'Failed to approve colors.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }
    