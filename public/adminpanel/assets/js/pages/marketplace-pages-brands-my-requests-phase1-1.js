const phase1Data = document.getElementById("phase1-697aee946af4").dataset;

        $('#statusFilter').on('change', function() {
            let status = $(this).val();
            window.location.href = (phase1Data.v0 + '?status=') + status;
        });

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
                    form.attr('action', (phase1Data.v1 + '/') + requestId);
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
                        }
                    });
                }
            });
        }
    