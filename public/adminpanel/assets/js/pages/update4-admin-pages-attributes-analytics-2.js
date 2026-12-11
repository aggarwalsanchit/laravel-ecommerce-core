const __panelU4_a8114f0d6c45 = Array.from({length:2}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

// Attributes by Type Chart
if (__panelU4_a8114f0d6c45[0]) {
const typeCtx = document.getElementById('typeChart').getContext('2d');
const typeData = __panelU4_a8114f0d6c45[1];
new Chart(typeCtx, {
    type: 'pie',
    data: {
        labels: typeData.map(item => {
            const types = {
                'text': 'Text', 'textarea': 'Textarea', 'number': 'Number', 'decimal': 'Decimal',
                'select': 'Select', 'multiselect': 'Multi-Select', 'checkbox': 'Checkbox', 'radio': 'Radio',
                'date': 'Date', 'datetime': 'Date/Time', 'color': 'Color', 'image': 'Image',
                'file': 'File', 'url': 'URL', 'email': 'Email', 'phone': 'Phone'
            };
            return types[item.type] || item.type;
        }),
        datasets: [{
            data: typeData.map(item => item.count),
            backgroundColor: [
                '#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1',
                '#fd7e14', '#20c997', '#d63384', '#0dcaf0', '#6c757d',
                '#adb5bd', '#343a40', '#f8f9fa', '#2c3e50', '#3498db', '#9b59b6'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'right' },
            tooltip: { callbacks: { label: function(context) { return `${context.label}: ${context.raw} attributes`; } } }
        }
    }
});
}
