{{-- resources/views/admin/pages/sizes/requests.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Size Requests')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Size Requests from Vendors</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.sizes.index') }}">Sizes</a></li>
                        <li class="breadcrumb-item active">Requests</li>
                    </ol>
                </div>
            </div>

            {{-- Statistics Cards --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Pending</h6>
                                    <h2 class="mb-0">{{ $statistics['total_pending'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-clock" style="font-size: 40px; opacity: 0.5;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Approved</h6>
                                    <h2 class="mb-0">{{ $statistics['total_approved'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-check" style="font-size: 40px; opacity: 0.5;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Rejected</h6>
                                    <h2 class="mb-0">{{ $statistics['total_rejected'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-x" style="font-size: 40px; opacity: 0.5;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Requests</h6>
                                    <h2 class="mb-0">{{ $statistics['total_requests'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-file" style="font-size: 40px; opacity: 0.5;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h3 class="card-title mb-0">Size Requests</h3>
                            <div class="d-flex gap-2">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="ti ti-filter me-1"></i> Filter: 
                                        @if($status == 'pending') Pending
                                        @elseif($status == 'approved') Approved
                                        @elseif($status == 'rejected') Rejected
                                        @else All @endif
                                    </button>
                                    <ul class="dropdown-menu" id="statusFilter">
                                        <li><a class="dropdown-item" href="#" data-status="pending">Pending</a></li>
                                        <li><a class="dropdown-item" href="#" data-status="approved">Approved</a></li>
                                        <li><a class="dropdown-item" href="#" data-status="rejected">Rejected</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="#" data-status="all">All Requests</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">

                            {{-- Search --}}
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="searchInput" placeholder="Search by size name or code..." value="{{ request('search') }}">
                                        <button class="btn btn-primary" type="button" id="searchBtn">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        <button class="btn btn-secondary" type="button" id="clearSearch" style="display: none;">
                                            <i class="ti ti-x"></i> Clear
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="d-flex gap-2 justify-content-end flex-wrap">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="ti ti-gender-male"></i> Gender
                                            </button>
                                            <ul class="dropdown-menu" id="genderFilter">
                                                <li><a class="dropdown-item" href="#" data-gender="">All</a></li>
                                                <li><a class="dropdown-item" href="#" data-gender="Men">Men</a></li>
                                                <li><a class="dropdown-item" href="#" data-gender="Women">Women</a></li>
                                                <li><a class="dropdown-item" href="#" data-gender="Unisex">Unisex</a></li>
                                                <li><a class="dropdown-item" href="#" data-gender="Kids">Kids</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Bulk Actions for Requests --}}
                            @can('edit_sizes')
                            <div class="row mb-3">
                                <div class="col-12">
                                    <div class="btn-group flex-wrap gap-2">
                                        <button type="button" class="btn btn-outline-success btn-sm" onclick="bulkRequestAction('approve')">
                                            <i class="ti ti-check"></i> Approve Selected
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="bulkRequestAction('reject')">
                                            <i class="ti ti-x"></i> Reject Selected
                                        </button>
                                        @can('delete_sizes')<button type="button" class="btn btn-outline-secondary btn-sm" onclick="bulkRequestAction('delete')">
                                            <i class="ti ti-trash"></i> Delete Selected
                                        </button>@endcan
                                    </div>
                                </div>
                            </div>
                            @endcan

                            {{-- Requests Table --}}
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th style="width: 50px;"><input type="checkbox" class="form-check-input" id="selectAll"></th>
                                            <th>ID</th>
                                            <th>Requested Size</th>
                                            <th>Code</th>
                                            <th>Gender</th>
                                            <th>Requested By</th>
                                            <th>Request Date</th>
                                            <th>Status</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($requests as $request)
                                            @php
                                                $statusBadge = [
                                                    'pending' => '<span class="badge bg-warning">Pending</span>',
                                                    'approved' => '<span class="badge bg-success">Approved</span>',
                                                    'rejected' => '<span class="badge bg-danger">Rejected</span>',
                                                ][$request->status] ?? '<span class="badge bg-secondary">Unknown</span>';
                                                
                                                $genderColors = [
                                                    'Men' => 'primary',
                                                    'Women' => 'danger',
                                                    'Unisex' => 'info',
                                                    'Kids' => 'success',
                                                ];
                                                $genderColor = $genderColors[$request->requested_gender] ?? 'secondary';
                                            @endphp
                                            <tr>
                                                <td><input type="checkbox" class="form-check-input request-checkbox" value="{{ $request->id }}"></td>
                                                <td>#{{ $request->id }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <i class="ti ti-ruler text-primary"></i>
                                                        <strong>{{ $request->requested_name }}</strong>
                                                    </div>
                                                    @if($request->description)
                                                        <small class="text-muted">{{ Str::limit($request->description, 50) }}</small>
                                                    @endif
                                                </td>
                                                <td><code>{{ $request->requested_code }}</code></td>
                                                <td>
                                                    <span class="badge bg-{{ $genderColor }}">{{ $request->requested_gender }}</span>
                                                </td>
                                                <td>
                                                    @if($request->vendor)
                                                        Vendor #{{ $request->vendor_id }}<br>
                                                        <small class="text-muted">{{ $request->vendor->name ?? 'N/A' }}</small>
                                                    @else
                                                        <span class="text-muted">Unknown Vendor</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    {{ $request->created_at->format('M d, Y H:i') }}<br>
                                                    <small class="text-muted">{{ $request->created_at->diffForHumans() }}</small>
                                                </td>
                                                <td>{!! $statusBadge !!}</td>
                                                <td class="text-center">
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="{{ route('admin.sizes.requests.show', $request->id) }}" class="btn btn-info" title="View Details">
                                                            <i class="ti ti-eye"></i>
                                                        </a>
                                                        @if($request->status === 'pending')
                                                            @can('edit_sizes')
                                                                <button type="button" class="btn btn-success" onclick="approveRequest({{ $request->id }})" title="Approve">
                                                                    <i class="ti ti-check"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-warning" onclick="showRejectModal({{ $request->id }})" title="Reject">
                                                                    <i class="ti ti-x"></i>
                                                                </button>
                                                            @endcan
                                                        @endif
                                                        @if($request->status !== 'approved')
                                                            @can('delete_sizes')
                                                                <button type="button" class="btn btn-danger" onclick="deleteRequest({{ $request->id }}, '{{ $request->requested_name }}')" title="Delete">
                                                                    <i class="ti ti-trash"></i>
                                                                </button>
                                                            @endcan
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center py-5 table-empty">
                                                    <i class="ti ti-inbox" style="font-size: 48px; opacity: 0.5;"></i>
                                                    <h5 class="mt-3">No Size Requests Found</h5>
                                                    <p class="text-muted">When vendors request new sizes, they will appear here.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- Pagination --}}
                            <div class="mt-3">
                                {{ $requests->appends(request()->query())->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bulk Action Form --}}
    <form id="bulkRequestForm" method="POST" action="{{ route('admin.sizes.requests.bulk-action') }}" style="display: none;">
        @csrf
        <input type="hidden" name="action" id="bulkAction">
        <input type="hidden" name="request_ids" id="bulkRequestIds">
    </form>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            // Search functionality
            $('#searchBtn').on('click', function() {
                let search = $('#searchInput').val();
                let status = '{{ $status }}';
                let gender = $('#genderFilter .dropdown-item.active').data('gender') || '';
                window.location.href = '{{ route("admin.sizes.requests") }}?search=' + search + '&status=' + status + '&gender=' + gender;
            });

            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) {
                    $('#searchBtn').click();
                }
            });

            $('#clearSearch').on('click', function() {
                let status = '{{ $status }}';
                window.location.href = '{{ route("admin.sizes.requests") }}?status=' + status;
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
                window.location.href = '{{ route("admin.sizes.requests") }}?status=' + status + '&search=' + search + '&gender=' + gender;
            });

            // Gender filter
            $('#genderFilter .dropdown-item').on('click', function(e) {
                e.preventDefault();
                let gender = $(this).data('gender');
                let status = '{{ $status }}';
                let search = $('#searchInput').val();
                $('#genderFilter .dropdown-item').removeClass('active');
                $(this).addClass('active');
                window.location.href = '{{ route("admin.sizes.requests") }}?gender=' + gender + '&status=' + status + '&search=' + search;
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
                        url: '{{ url("admin/sizes/requests") }}/' + requestId,
                        type: 'DELETE',
                        data: { _token: '{{ csrf_token() }}' },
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


    </script>
@include('admin.pages.catalog-review-script', ['catalogReviewKind' => 'sizes'])
@endpush

@push('styles')
    <style>
        .btn-group-sm .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
    </style>
@endpush