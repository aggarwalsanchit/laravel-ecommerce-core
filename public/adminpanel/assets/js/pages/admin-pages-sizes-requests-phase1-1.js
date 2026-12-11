const phase1Data = document.getElementById("phase1-ea345d0cc047").dataset;

        $(document).ready(function() {
            // Search functionality
            $('#searchBtn').on('click', function() {
                let search = $('#searchInput').val();
                let status = (phase1Data.v0);
                let gender = $('#genderFilter .dropdown-item.active').data('gender') || '';
                window.location.href = (phase1Data.v1 + '?search=') + search + '&status=' + status + '&gender=' + gender;
            });

            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) {
                    $('#searchBtn').click();
                }
            });

            $('#clearSearch').on('click', function() {
                let status = (phase1Data.v2);
                window.location.href = (phase1Data.v3 + '?status=') + status;
            });

            if ($('#searchInput').val()) {
                $('#clearSearch').show();
            }

            // Status filter
            $('#statusFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let status = $(this).data('status');
                let search = $('#searchInput').val();
                let gender = $('#genderFilter .dropdown-item.active').data('gender') || '';
                window.location.href = (phase1Data.v4 + '?status=') + status + '&search=' + search + '&gender=' + gender;
            });

            // Gender filter
            $('#genderFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let gender = $(this).data('gender');
                let status = (phase1Data.v5);
                let search = $('#searchInput').val();
                $('#genderFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                window.location.href = (phase1Data.v6 + '?gender=') + gender + '&status=' + status + '&search=' + search;
            });

            // Select All
            $('#selectAll').on('change', function() {
                $('.request-checkbox').prop('checked', $(this).prop('checked'));
            });

            $('.request-checkbox').on('change', function() {
                let allChecked = $('.request-checkbox:checked').length === $('.request-checkbox').length;
                $('#selectAll').prop('checked', allChecked);
            });
        });





        function deleteRequest(requestId, requestName) {
            Swal.fire({
                title: 'Delete Request?',
                text: `Are you sure you want to delete the request for "${requestName}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: (phase1Data.v7 + '/') + requestId,
                        type: 'DELETE',
                        data: { _token: (phase1Data.v8) },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => location.reload());
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON?.message || 'Failed to delete request.',
                                confirmButtonColor: '#d33'
                            });
                        }
                    });
                }
            });
        }


    