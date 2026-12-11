{{-- resources/views/marketplace/pages/attributes/my-value-requests.blade.php --}}
@extends('management.layouts.app')

@section('title', 'My Attribute Value Requests')

@section('content')
<div class="page-content">
    <div class="page-container">
        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">My Attribute Value Requests</h4>
            </div>
            <div class="text-end">
                <ol class="breadcrumb m-0 py-0">
                    <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('vendor.attributes.index') }}">Attributes</a></li>
                    <li class="breadcrumb-item active">Value Requests</li>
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
                            <i class="ti ti-file panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div><h6 class="mb-0">Pending</h6><h2 class="mb-0">{{ $statistics['pending'] ?? 0 }}</h2></div>
                            <i class="ti ti-clock panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div><h6 class="mb-0">Approved</h6><h2 class="mb-0">{{ $statistics['approved'] ?? 0 }}</h2></div>
                            <i class="ti ti-circle-check panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div><h6 class="mb-0">Rejected</h6><h2 class="mb-0">{{ $statistics['rejected'] ?? 0 }}</h2></div>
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
                        <label class="form-label">Filter by Attribute</label>
                        <select class="form-select" id="attributeFilter">
                            <option value="">All Attributes</option>
                            @foreach($attributes as $attribute)
                                <option value="{{ $attribute->id }}" {{ request('attribute_id') == $attribute->id ? 'selected' : '' }}>
                                    {{ $attribute->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <a href="{{ route('vendor.attributes.value-request.create') }}" class="btn btn-primary w-100">
                            <i class="ti ti-plus"></i> Request New Value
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
                                <th>Value</th>
                                <th>Attribute</th>
                                <th>Label</th>
                                <th>Color</th>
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
                                            @if($request->requested_color_code)
                                                <div style="width: 25px; height: 25px; background-color: {{ $request->requested_color_code }}; border-radius: 50%; border: 1px solid #ddd;"></div>
                                            @else
                                                <i class="ti ti-tag text-primary"></i>
                                            @endif
                                            <strong>{{ $request->requested_value }}</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">{{ $request->attribute->name ?? 'Unknown' }}</span>
                                    </td>
                                    <td>{{ $request->requested_label ?? '—' }}</td>
                                    <td>
                                        @if($request->requested_color_code)
                                            <div style="width: 30px; height: 30px; background-color: {{ $request->requested_color_code }}; border-radius: 50%; border: 1px solid #ddd;"></div>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        {{ $request->created_at->format('M d, Y') }}<br>
                                        <small class="text-muted">{{ $request->created_at->diffForHumans() }}</small>
                                    </td>
                                    <td><span class="badge {{ $statusClass }}">{{ ucfirst($request->status) }}</span></td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="{{ route('vendor.attributes.value-requests.show', $request->id) }}" class="btn btn-info" title="View Details">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            @if($request->status === 'pending')
                                                <button type="button" class="btn btn-danger" onclick="cancelValueRequest({{ $request->id }}, @js($request->requested_value))" title="Cancel Request">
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
                                            <h5 class="mt-3">No Value Requests Found</h5>
                                            <p class="text-muted">You haven't submitted any attribute value requests yet.</p>
                                            <a href="{{ route('vendor.attributes.value-request.create') }}" class="btn btn-primary mt-2">
                                                <i class="ti ti-plus"></i> Request New Value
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
<span hidden id="phase1-bac9c0814b1c" data-v0="{{ route("vendor.attributes.value-requests.index") }}" data-v1="{{ route("vendor.attributes.value-requests.index") }}" data-v2="{{ url("vendor/attributes/value-requests") }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-attributes-my-value-requests-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-attributes-my-value-requests-be77c10500.css') }}?v=be77c10500">
@endpush