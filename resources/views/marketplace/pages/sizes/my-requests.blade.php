{{-- resources/views/marketplace/pages/sizes/my-requests.blade.php --}}
@extends('management.layouts.app')

@section('title', 'My Size Requests')

@section('content')
<div class="page-content">
    <div class="page-container">
        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">My Size Requests</h4>
            </div>
            <div class="text-end">
                <ol class="breadcrumb m-0 py-0">
                    <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('vendor.sizes.index') }}">Sizes</a></li>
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
                            <div>
                                <h6 class="mb-0">Total Requests</h6>
                                <h2 class="mb-0">{{ $statistics['total'] ?? 0 }}</h2>
                            </div>
                            <i class="ti ti-file panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="mb-0">Pending</h6>
                                <h2 class="mb-0">{{ $statistics['pending'] ?? 0 }}</h2>
                            </div>
                            <i class="ti ti-clock panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="mb-0">Approved</h6>
                                <h2 class="mb-0">{{ $statistics['approved'] ?? 0 }}</h2>
                            </div>
                            <i class="ti ti-circle-check panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="mb-0">Rejected</h6>
                                <h2 class="mb-0">{{ $statistics['rejected'] ?? 0 }}</h2>
                            </div>
                            <i class="ti ti-circle-x panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filter Section --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Filter by Status</label>
                        <select class="form-select" id="statusFilter">
                            <option value="">All Requests</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Filter by Gender</label>
                        <select class="form-select" id="genderFilter">
                            <option value="">All Genders</option>
                            <option value="Men" {{ request('gender') == 'Men' ? 'selected' : '' }}>Men</option>
                            <option value="Women" {{ request('gender') == 'Women' ? 'selected' : '' }}>Women</option>
                            <option value="Unisex" {{ request('gender') == 'Unisex' ? 'selected' : '' }}>Unisex</option>
                            <option value="Kids" {{ request('gender') == 'Kids' ? 'selected' : '' }}>Kids</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <a href="{{ route('vendor.sizes.request.create') }}" class="btn btn-primary w-100">
                            <i class="ti ti-plus"></i> Request New Size
                        </a>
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
                                <th>Requested Size</th>
                                <th>Code</th>
                                <th>Gender</th>
                                <th>Categories</th>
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
                                    
                                    $genderClass = [
                                        'Men' => 'primary',
                                        'Women' => 'danger',
                                        'Unisex' => 'info',
                                        'Kids' => 'success',
                                    ][$request->requested_gender] ?? 'secondary';
                                @endphp
                                <tr>
                                    <td>#{{ $request->id }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="ti ti-ruler text-primary"></i>
                                            <div>
                                                <strong>{{ $request->requested_name }}</strong>
                                                @if($request->description)
                                                    <br><small class="text-muted">{{ Str::limit($request->description, 50) }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><code>{{ $request->requested_code }}</code></td>
                                    <td>
                                        <span class="badge bg-{{ $genderClass }}">{{ $request->requested_gender }}</span>
                                    </td>
                                    <td>
                                        @if($request->requested_category_ids && count($request->requested_category_ids) > 0)
                                            <span class="badge bg-info">{{ count($request->requested_category_ids) }} categories</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $request->created_at->format('M d, Y') }}<br>
                                        <small class="text-muted">{{ $request->created_at->diffForHumans() }}</small>
                                    </td>
                                    <td><span class="badge {{ $statusClass }}">{{ ucfirst($request->status) }}</span></td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="{{ route('vendor.sizes.requests.show', $request->id) }}" class="btn btn-info" title="View Details">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            @if($request->status === 'pending')
                                                <button type="button" class="btn btn-danger" onclick="cancelRequest({{ $request->id }}, @js($request->requested_name))" title="Cancel Request">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 table-empty">
                                        <div class="text-center">
                                            <i class="ti ti-inbox panel-u4-icon-48"></i>
                                            <h5 class="mt-3">No Size Requests Found</h5>
                                            <p class="text-muted">You haven't submitted any size requests yet.</p>
                                            <a href="{{ route('vendor.sizes.request.create') }}" class="btn btn-primary mt-2">
                                                <i class="ti ti-plus"></i> Request New Size
                                            </a>
                                        </div>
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

<form id="cancelForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<span hidden id="phase1-aa7a46a29708" data-v0="{{ route("vendor.sizes.requests.index") }}" data-v1="{{ route("vendor.sizes.requests.index") }}" data-v2="{{ url("vendor/sizes/requests") }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-sizes-my-requests-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-sizes-my-requests-be77c10500.css') }}?v=be77c10500">
@endpush