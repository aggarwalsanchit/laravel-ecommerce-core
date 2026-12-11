const __panelU4_ee7f2ac43034 = Array.from({length:5}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            // Performance Chart
            if (__panelU4_ee7f2ac43034[0]) {
                const perfCtx = document.getElementById('performanceChart').getContext('2d');
                new Chart(perfCtx, {
                    type: 'line',
                    data: {
                        labels: __panelU4_ee7f2ac43034[1],
                        datasets: [{
                                label: 'Views',
                                data: __panelU4_ee7f2ac43034[2],
                                borderColor: '#0d6efd',
                                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                                tension: 0.4,
                                fill: true,
                                yAxisID: 'y'
                            },
                            {
                                label: 'Orders',
                                data: __panelU4_ee7f2ac43034[3],
                                borderColor: '#198754',
                                backgroundColor: 'rgba(25, 135, 84, 0.1)',
                                tension: 0.4,
                                fill: true,
                                yAxisID: 'y'
                            },
                            {
                                label: 'Revenue',
                                data: __panelU4_ee7f2ac43034[4],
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
                            intersect: false,
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        let value = context.raw;
                                        if (context.dataset.label === 'Revenue') {
                                            return label + ': $' + value.toLocaleString();
                                        }
                                        return label + ': ' + value.toLocaleString();
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Views & Orders',
                                    color: '#6c757d'
                                },
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString();
                                    }
                                }
                            },
                            y1: {
                                beginAtZero: true,
                                position: 'right',
                                title: {
                                    display: true,
                                    text: 'Revenue ($)',
                                    color: '#6c757d'
                                },
                                ticks: {
                                    callback: function(value) {
                                        return '$' + value.toLocaleString();
                                    }
                                },
                                grid: {
                                    drawOnChartArea: false,
                                }
                            }
                        }
                    }
                });
            }
        });

        // Refresh Analytics
        function refreshAnalytics() {
            Swal.fire({
                title: 'Refresh Data?',
                text: 'This will fetch the latest analytics data.',
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                confirmButtonText: 'Yes, refresh!'
            }).then((result) => {
                if (result.isConfirmed) {
                    location.reload();
                }
            });
        }
    