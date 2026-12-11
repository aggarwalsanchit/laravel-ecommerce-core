const phase1Data = document.getElementById("phase1-aa7a46a29708").dataset;

    // Filter handlers
    $('#statusFilter').on('change', function() {
        let status = $(this).val();
        let gender = $('#genderFilter').val();
        let url = (phase1Data.v0 + '?');
        let params = [];
        
        if (status) params.push('status=' + status);
        if (gender) params.push('gender=' + gender);
        
        window.location.href = url + params.join('&');
    });

    $('#genderFilter').on('change', function() {
        let status = $('#statusFilter').val();
        let gender = $(this).val();
        let url = (phase1Data.v1 + '?');
        let params = [];
        
        if (status) params.push('status=' + status);
        if (gender) params.push('gender=' + gender);
        
        window.location.href = url + params.join('&');
    });

    // Cancel request function
    function cancelRequest(requestId, requestName) {
        Swal.fire({
            title: 'Cancel Request?',
            text: `Are you sure you want to cancel the request for "${requestName}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                let form = $('#cancelForm');
                form.attr('action', (phase1Data.v2 + '/') + requestId);
                
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Cancelled!',
                            text: 'Request cancelled successfully.',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON?.message || 'Failed to cancel request.',
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            }
        });
    }
