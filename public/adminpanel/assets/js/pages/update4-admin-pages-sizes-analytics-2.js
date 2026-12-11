const __panelU4_b3f2468aaebb = Array.from({length:3}, (_, i) => JSON.parse(document.currentScript.getAttribute("data-u4-" + i)));

function approveAllPending() {
    let pendingIds = __panelU4_b3f2468aaebb[0];
    if (pendingIds.length === 0) {
        Swal.fire({ icon: 'info', title: 'No Pending Sizes', text: 'There are no pending sizes to approve.', confirmButtonColor: '#6c757d' });
        return;
    }
    Swal.fire({
        title: 'Approve All Pending?',
        text: `Are you sure you want to approve ${pendingIds.length} pending size(s)?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        confirmButtonText: 'Yes, approve all!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: (String(__panelU4_b3f2468aaebb[1] ?? '')),
                type: 'POST',
                data: { _token: (String(__panelU4_b3f2468aaebb[2] ?? '')), action: 'approve', size_ids: JSON.stringify(pendingIds) },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({ icon: 'success', title: 'Success!', text: response.message, timer: 1500, showConfirmButton: false }).then(() => location.reload());
                    }
                },
                error: function() {
                    Swal.fire({ icon: 'error', title: 'Error!', text: 'Failed to approve sizes.', confirmButtonColor: '#d33' });
                }
            });
        }
    });
}
