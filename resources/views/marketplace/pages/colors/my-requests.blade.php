{{-- resources/views/marketplace/pages/colors/my-requests.blade.php --}}
@extends('management.layouts.app')

@section('title', 'My Color Requests')

@section('content')
<div class="page-content">
    <div class="page-container">
        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">My Color Requests</h4>
            </div>
            <div class="text-end">
                <ol class="breadcrumb m-0 py-0">
                    <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('vendor.colors.index') }}">Colors</a></li>
                    <li class="breadcrumb-item active">My Requests</li>
                </ol>
            </div>
        </div>

        {{-- Statistics Cards --}}
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div><h6 class="mb-0">Total Requests</h6><h2 class="mb-0">{{ $statistics['total'] ?? 0 }}</h2></div>
                            <i class="ti ti-file" style="font-size: 40px; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div><h6 class="mb-0">Pending</h6><h2 class="mb-0">{{ $statistics['pending'] ?? 0 }}</h2></div>
                            <i class="ti ti-clock" style="font-size: 40px; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div><h6 class="mb-0">Approved</h6><h2 class="mb-0">{{ $statistics['approved'] ?? 0 }}</h2></div>
                            <i class="ti ti-circle-check" style="font-size: 40px; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div><h6 class="mb-0">Rejected</h6><h2 class="mb-0">{{ $statistics['rejected'] ?? 0 }}</h2></div>
                            <i class="ti ti-circle-x" style="font-size: 40px; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filter --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <select class="form-select" id="statusFilter">
                            <option value="">All Requests</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Requests Table --}}
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover text-nowrap mb-0">
                        <thead class="bg-dark-subtle">
                            <tr>
                                <th>ID</th>
                                <th>Requested Color</th>
                                <th>Hex Code</th>
                                <th>Request Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($requests as $request)
                                @php
                                    $statusClass = [
                                        'pending' => 'bg-warning',
                                        'approved' => 'bg-success',
                                        'rejected' => 'bg-danger',
                                    ][$request->status] ?? 'bg-secondary';
                                @endphp
                                <tr>
                                    <td>#{{ $request->id }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div style="width: 25px; height: 25px; background-color: {{ $request->requested_code }}; border-radius: 50%; border: 1px solid #ddd;"></div>
                                            <strong>{{ $request->requested_name }}</strong>
                                        </div>
                                        @if($request->description)
                                            <br><small class="text-muted">{{ Str::limit($request->description, 50) }}</small>
                                        @endif
                                    </td>
                                    <td><code>{{ $request->requested_code }}</code></td>
                                    <td>
                                        {{ $request->created_at->format('M d, Y') }}<br>
                                        <small class="text-muted">{{ $request->created_at->diffForHumans() }}</small>
                                    </td>
                                    <td><span class="badge {{ $statusClass }}">{{ ucfirst($request->status) }}</span></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('vendor.colors.requests.show', $request->id) }}" class="btn btn-info">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            @if($request->status === 'pending')
                                                <button type="button" class="btn btn-danger" onclick="cancelRequest({{ $request->id }}, @js($request->requested_name))">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 table-empty">
                                        <i class="ti ti-inbox" style="font-size: 48px; opacity: 0.5;"></i>
                                        <h5 class="mt-3">No Requests Found</h5>
                                        <p class="text-muted">You haven't submitted any color requests yet.</p>
                                        <a href="{{ route('vendor.colors.request.create') }}" class="btn btn-primary mt-2">
                                            <i class="ti ti-plus"></i> Request New Color
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $requests->appends(request()->query())->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>

<form id="cancelForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$('#statusFilter').on('change', function() {
    let status = $(this).val();
    window.location.href = '{{ route("vendor.colors.requests.index") }}?status=' + status;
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
            form.attr('action', '{{ url("vendor/colors/requests") }}/' + requestId);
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
</script>
@endpush