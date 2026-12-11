const __panelU4_8932de60719a = Array.from({length:7}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

// Groups by Position Chart
if (__panelU4_8932de60719a[0]) {
const positionCtx = document.getElementById('positionChart').getContext('2d');
const positionData = __panelU4_8932de60719a[1];
new Chart(positionCtx, {
    type: 'doughnut',
    data: {
        labels: positionData.map(item => item.position.charAt(0).toUpperCase() + item.position.slice(1)),
        datasets: [{
            data: positionData.map(item => item.count),
            backgroundColor: ['#0d6efd', '#20c997', '#6c757d'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: function(context) { return `${context.label}: ${context.raw} groups`; } } }
        }
    }
});
}

// Groups by Status Chart
if (__panelU4_8932de60719a[2]) {
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusData = __panelU4_8932de60719a[3];
new Chart(statusCtx, {
    type: 'pie',
    data: {
        labels: statusData.map(item => item.status === 'active' ? 'Active' : 'Inactive'),
        datasets: [{
            data: statusData.map(item => item.count),
            backgroundColor: ['#198754', '#dc3545'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: function(context) { return `${context.label}: ${context.raw} groups`; } } }
        }
    }
});
}

function approveAllPending() {
    let pendingIds = __panelU4_8932de60719a[4];
    if (pendingIds.length === 0) {
        Swal.fire({
            icon: 'info',
            title: 'No Pending Groups',
            text: 'There are no pending attribute groups to approve.',
            confirmButtonColor: '#6c757d'
        });
        return;
    }
    
    Swal.fire({
        title: 'Approve All Pending?',
        text: `Are you sure you want to approve ${pendingIds.length} pending group(s)?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, approve all!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: (String(__panelU4_8932de60719a[5] ?? '')),
                type: 'POST',
                data: {
                    _token: (String(__panelU4_8932de60719a[6] ?? '')),
                    action: 'approve',
                    group_ids: JSON.stringify(pendingIds)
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
                        text: xhr.responseJSON?.message || 'Failed to approve groups.',
                        confirmButtonColor: '#d33'
                    });
                }
            });
        }
    });
}
