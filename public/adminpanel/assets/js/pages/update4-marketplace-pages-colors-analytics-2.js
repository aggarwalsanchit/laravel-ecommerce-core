const __panelU4_5e7d4175724f = Array.from({length:5}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

        // Color Distribution Chart
        const distCtx = document.getElementById('colorDistributionChart').getContext('2d');
        new Chart(distCtx, {
            type: 'doughnut',
            data: {
                labels: __panelU4_5e7d4175724f[0],
                datasets: [{
                    data: __panelU4_5e7d4175724f[1],
                    backgroundColor: __panelU4_5e7d4175724f[2],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        // Growth Chart
        const growthCtx = document.getElementById('growthChart').getContext('2d');
        new Chart(growthCtx, {
            type: 'line',
            data: {
                labels: __panelU4_5e7d4175724f[3],
                datasets: [{
                    label: 'New Colors',
                    data: __panelU4_5e7d4175724f[4],
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });
    