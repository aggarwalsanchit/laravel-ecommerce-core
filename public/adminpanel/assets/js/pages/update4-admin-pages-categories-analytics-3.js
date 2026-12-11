const __panelU4_3aff12f19f7f = Array.from({length:10}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            // Category Growth Chart
            if (__panelU4_3aff12f19f7f[0]) {
                var ctx = document.getElementById('categoryGrowthChart').getContext('2d');
                var categoryGrowthChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: __panelU4_3aff12f19f7f[1],
                        datasets: [{
                            label: 'Products Added',
                            data: __panelU4_3aff12f19f7f[2],
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.1)',
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#0d6efd',
                            pointBorderColor: '#fff',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + context.raw
                                            .toLocaleString() + ' products';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Number of Products',
                                    color: '#6c757d'
                                },
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString();
                                    }
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Date',
                                    color: '#6c757d'
                                }
                            }
                        }
                    }
                });
            }
        });

        // Approve Category
        function approveCategory(categoryId) {
            Swal.fire({
                title: 'Approve Category?',
                text: 'Are you sure you want to approve this category?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, approve it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (String(__panelU4_3aff12f19f7f[3] ?? '') + '/') + categoryId + '/approve',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_3aff12f19f7f[4] ?? ''))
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
                                text: xhr.responseJSON?.message ||
                                    'Failed to approve category.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        // Show Reject Modal
        function showRejectModal(categoryId, categoryName) {
            Swal.fire({
                title: 'Reject Category',
                html: `
                    <p>Are you sure you want to reject <strong>"${categoryName}"</strong>?</p>
                    <textarea id="rejectionReason" class="swal2-textarea" placeholder="Please provide a reason for rejection..." rows="3"></textarea>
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
                        url: (String(__panelU4_3aff12f19f7f[5] ?? '') + '/') + categoryId + '/reject',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_3aff12f19f7f[6] ?? '')),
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
                                text: xhr.responseJSON?.message || 'Failed to reject category.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        // Approve All Pending
        function approveAllPending() {
            Swal.fire({
                title: 'Approve All Pending?',
                text: 'Are you sure you want to approve all pending categories?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, approve all!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (String(__panelU4_3aff12f19f7f[7] ?? '')),
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_3aff12f19f7f[8] ?? '')),
                            action: 'approve',
                            category_ids: JSON.stringify(__panelU4_3aff12f19f7f[9])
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
                                text: xhr.responseJSON?.message ||
                                    'Failed to approve categories.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }
    