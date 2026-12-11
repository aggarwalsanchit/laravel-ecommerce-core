const __panelU4_8f683c73df80 = Array.from({length:6}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        if (__panelU4_8f683c73df80[0]) {
            const analyticsData = __panelU4_8f683c73df80[1];
            new Chart(document.getElementById('analyticsChart'), {
                type: 'line',
                data: {
                    labels: analyticsData.map(item => new Date(item.date).toLocaleDateString('en-US', {
                        month: 'short',
                        day: 'numeric'
                    })),
                    datasets: [{
                            label: 'Views',
                            data: analyticsData.map(item => item.view_count),
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.1)',
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Orders',
                            data: analyticsData.map(item => item.order_count),
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.1)',
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Revenue ($)',
                            data: analyticsData.map(item => item.total_revenue),
                            borderColor: '#ffc107',
                            backgroundColor: 'rgba(255, 193, 7, 0.1)',
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Views & Orders'
                            }
                        },
                        y1: {
                            beginAtZero: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Revenue ($)'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        }

        function approveColor(colorId) {
            Swal.fire({
                title: 'Approve Color?',
                text: 'Are you sure you want to approve this color?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                confirmButtonText: 'Yes, approve it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (String(__panelU4_8f683c73df80[2] ?? '') + '/') + colorId + '/approve',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_8f683c73df80[3] ?? ''))
                        },
                        success: function(response) {
                            if (response.success) Swal.fire({
                                icon: 'success',
                                title: 'Approved!',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => location.reload());
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Failed to approve color.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }

        function showRejectModal(colorId) {
            Swal.fire({
                title: 'Reject Color',
                html: '<textarea id="rejectionReason" class="swal2-textarea" placeholder="Please provide a reason for rejection..." rows="3"></textarea>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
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
                        url: (String(__panelU4_8f683c73df80[4] ?? '') + '/') + colorId + '/reject',
                        type: 'POST',
                        data: {
                            _token: (String(__panelU4_8f683c73df80[5] ?? '')),
                            rejection_reason: result.value.reason
                        },
                        success: function(response) {
                            if (response.success) Swal.fire({
                                icon: 'success',
                                title: 'Rejected!',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => location.reload());
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Failed to reject color.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }
    