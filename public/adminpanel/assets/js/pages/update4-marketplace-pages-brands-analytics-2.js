const __panelU4_7e4a3f2c4204 = Array.from({length:2}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        $(document).ready(function() {
            // Category Growth Chart
            var ctx = document.getElementById('categoryGrowthChart').getContext('2d');
            var categoryGrowthChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: __panelU4_7e4a3f2c4204[0],
                    datasets: [{
                        label: 'New Categories',
                        data: __panelU4_7e4a3f2c4204[1],
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        tension: 0.4,
                        fill: true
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
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Categories'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Date'
                            }
                        }
                    }
                }
            });
        });
    