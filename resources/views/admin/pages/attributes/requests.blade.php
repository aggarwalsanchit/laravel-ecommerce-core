{{-- resources/views/admin/pages/attributes/requests.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Attribute Requests')

@section('content')
<div class="page-content">
    <div class="page-container">
        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">Attribute Requests from Vendors</h4>
            </div>
            <div class="text-end">
                <ol class="breadcrumb m-0 py-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.attributes.index') }}">Attributes</a></li>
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
                            <i class="ti ti-clock panel-u4-icon-40"></i>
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
                            <i class="ti ti-circle-check panel-u4-icon-40"></i>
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
                            <i class="ti ti-circle-x panel-u4-icon-40"></i>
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
                            <i class="ti ti-file panel-u4-icon-40"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h3 class="card-title mb-0">Attribute Requests</h3>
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
                            <a href="{{ route('admin.attributes.value-requests') }}" class="btn btn-secondary">
                                <i class="ti ti-list"></i> Value Requests
                            </a>
                        </div>
                    </div>
                    <div class="card-body">

                        {{-- Search --}}
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="searchInput" placeholder="Search by attribute name..." value="{{ request('search') }}">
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
                                            <i class="ti ti-typography"></i> Type
                                        </button>
                                        <ul class="dropdown-menu" id="typeFilter">
                                            <li><a class="dropdown-item" href="#" data-type="">All Types</a></li>
                                            <li><a class="dropdown-item" href="#" data-type="text">Text</a></li>
                                            <li><a class="dropdown-item" href="#" data-type="select">Select</a></li>
                                            <li><a class="dropdown-item" href="#" data-type="multiselect">Multi-Select</a></li>
                                            <li><a class="dropdown-item" href="#" data-type="number">Number</a></li>
                                            <li><a class="dropdown-item" href="#" data-type="date">Date</a></li>
                                            <li><a class="dropdown-item" href="#" data-type="color">Color</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Bulk Actions for Requests --}}
                        @can('edit_attributes', 'admin')
                        <div class="row mb-3">
                            <div class="col-12">
                                <div class="btn-group flex-wrap gap-2">
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="bulkRequestAction('approve')">
                                        <i class="ti ti-check"></i> Approve Selected
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="bulkRequestAction('reject')">
                                        <i class="ti ti-x"></i> Reject Selected
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="bulkRequestAction('delete')">
                                        <i class="ti ti-trash"></i> Delete Selected
                                    </button>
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
                                        <th>Requested Attribute</th>
                                        <th>Type</th>
                                        <th>Group</th>
                                        <th>Categories</th>
                                        <th>Settings</th>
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
                                                'pending' => '<span class="badge bg-warning"><i class="ti ti-clock"></i> Pending</span>',
                                                'approved' => '<span class="badge bg-success"><i class="ti ti-check"></i> Approved</span>',
                                                'rejected' => '<span class="badge bg-danger"><i class="ti ti-x"></i> Rejected</span>',
                                            ][$request->status] ?? '<span class="badge bg-secondary">Unknown</span>';
                                            
                                            $typeLabels = [
                                                'text' => 'Text', 'textarea' => 'Textarea', 'number' => 'Number',
                                                'select' => 'Select', 'multiselect' => 'Multi-Select',
                                                'checkbox' => 'Checkbox', 'radio' => 'Radio', 'date' => 'Date',
                                                'color' => 'Color', 'image' => 'Image'
                                            ];
                                            $typeLabel = $typeLabels[$request->requested_type] ?? ucfirst($request->requested_type);
                                            
                                            $settingsIcons = [];
                                            if ($request->is_required) $settingsIcons[] = '<i class="ti ti-asterisk text-danger" title="Required"></i>';
                                            if ($request->is_filterable) $settingsIcons[] = '<i class="ti ti-filter text-info" title="Filterable"></i>';
                                        @endphp
                                        <tr>
                                            <td class="ps-3">
                                                <input type="checkbox" class="form-check-input request-checkbox" value="{{ $request->id }}">
                                            </td>
                                            <td>#{{ $request->id }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="ti ti-forms text-primary"></i>
                                                    <div>
                                                        <strong>{{ $request->requested_name }}</strong>
                                                        @if($request->description)
                                                            <br><small class="text-muted">{{ Str::limit($request->description, 50) }}</small>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-info">{{ $typeLabel }}</span></td>
                                            <td>
                                                @if($request->requested_group_id)
                                                    <span class="badge bg-secondary">Group #{{ $request->requested_group_id }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($request->requested_category_ids && count($request->requested_category_ids) > 0)
                                                    <span class="badge bg-primary">{{ count($request->requested_category_ids) }} categories</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    {!! implode(' ', $settingsIcons) !!}
                                                </div>
                                            </td>
                                            <td>
                                                @if($request->vendor)
                                                    Vendor #{{ $request->vendor_id }}<br>
                                                    <small class="text-muted">{{ $request->vendor->name ?? 'N/A' }}</small>
                                                @else
                                                    <span class="text-muted">Unknown</span>
                                                @endif
                                            </td>
                                            <td>
                                                {{ $request->created_at->format('M d, Y H:i') }}<br>
                                                <small class="text-muted">{{ $request->created_at->diffForHumans() }}</small>
                                            </td>
                                            <td>{!! $statusBadge !!}</td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="{{ route('admin.attributes.requests.show', $request->id) }}" class="btn btn-info" title="View Details">
                                                        <i class="ti ti-eye"></i>
                                                    </a>
                                                    @if($request->status === 'pending')
                                                        @can('edit_attributes', 'admin')
                                                            <button type="button" class="btn btn-success" onclick="approveRequest({{ $request->id }})" title="Approve">
                                                                <i class="ti ti-check"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-warning" onclick="showRejectModal({{ $request->id }})" title="Reject">
                                                                <i class="ti ti-x"></i>
                                                            </button>
                                                        @endcan
                                                    @endif
                                                    @if($request->status !== 'approved')
                                                        @can('delete_attributes')
                                                            <button type="button" class="btn btn-danger" onclick="deleteRequest({{ $request->id }})" title="Delete">
                                                                <i class="ti ti-trash"></i>
                                                            </button>
                                                        @endcan
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="text-center py-5 table-empty">
                                                <div class="empty-state">
                                                    <i class="ti ti-inbox panel-u4-icon-48"></i>
                                                    <h5 class="mt-3">No Attribute Requests Found</h5>
                                                    <p class="text-muted">When vendors request new attributes, they will appear here.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        <div class="mt-3 d-flex justify-content-end">
                            {{ $requests->appends(request()->query())->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Bulk Action Form --}}
<form id="bulkRequestForm" method="POST" action="{{ route('admin.attributes.requests.bulk-action') }}" style="display: none;">
    @csrf
    <input type="hidden" name="action" id="bulkAction">
    <input type="hidden" name="request_ids" id="bulkRequestIds">
</form>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<span hidden id="phase1-645072bb4ed4" data-v0="{{ $status }}" data-v1="{{ route("admin.attributes.requests") }}" data-v2="{{ $status }}" data-v3="{{ route("admin.attributes.requests") }}" data-v4="{{ route("admin.attributes.requests") }}" data-v5="{{ $status }}" data-v6="{{ route("admin.attributes.requests") }}" data-v7="{{ url("admin/attributes/requests") }}" data-v8="{{ csrf_token() }}" data-v9="{{ url("admin/attributes/requests") }}" data-v10="{{ csrf_token() }}" data-v11="{{ url("admin/attributes/requests") }}" data-v12="{{ csrf_token() }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/admin-pages-attributes-requests-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-attributes-requests-640f6cee14.css') }}?v=640f6cee14">
@endpush