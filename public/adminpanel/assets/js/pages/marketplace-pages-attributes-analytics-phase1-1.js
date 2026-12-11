const phase1Data = document.getElementById("phase1-ec469650a2b5").dataset;

let chart;

function loadAnalytics() {
    let dateRange = $('#dateRange').val();
    
    $.ajax({
        url: (phase1Data.v0),
        data: { date_range: dateRange },
        success: function(response) {
            // Update total views
            $('#totalViews').text(response.total_views.toLocaleString());
            
            // Update chart
            if (chart) {
                chart.destroy();
            }
            
            chart = new Chart(document.getElementById('performanceChart'), {
                type: 'line',
                data: {
                    labels: response.chart_labels,
                    datasets: [{
                        label: 'Views',
                        data: response.chart_views,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'Orders',
                        data: response.chart_orders,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { position: 'top' }
                    }
                }
            });
        }
    });
}

$(document).ready(function() {
    loadAnalytics();
    $('#dateRange').on('change', loadAnalytics);
});
