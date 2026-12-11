{{-- resources/views/admin/pages/attributes/index.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Attributes')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Custom Attributes Management</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Attributes</li>
                    </ol>
                </div>
            </div>

            {{-- Statistics Cards --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Attributes</h6>
                                    <h2 class="mb-0">{{ $statistics['total'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-list panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Active Attributes</h6>
                                    <h2 class="mb-0">{{ $statistics['active'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-check panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Filterable</h6>
                                    <h2 class="mb-0">{{ $statistics['filterable'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-filter panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Pending Approval</h6>
                                    <h2 class="mb-0">{{ $statistics['pending'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-clock panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Second Row - Additional Stats --}}
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Required Attributes</h6>
                                <h2 class="mb-0">{{ $statistics['required'] ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Rejected</h6>
                                <h2 class="mb-0">{{ $statistics['rejected'] ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-dark text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Attribute Groups</h6>
                                <h2 class="mb-0">{{ $groups->count() ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h3 class="card-title mb-0">Attributes</h3>
                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.attributes.analytics') }}" class="btn btn-info">
                                    <i class="ti ti-chart-bar me-1"></i> Analytics
                                </a>
                                <a href="{{ route('admin.attributes.requests') }}" class="btn btn-success">
                                    <i class="ti ti-clipboard-list me-1"></i> Pending Requests
                                    @if(($statistics['pending'] ?? 0) > 0)
                                        <span class="badge bg-light text-dark ms-1">{{ $statistics['pending'] }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('admin.attribute-groups.index') }}" class="btn btn-secondary">
                                    <i class="ti ti-layout-sidebar me-1"></i> Attribute Groups
                                </a>
                                @can('create_attributes')
                                    <a href="{{ route('admin.attributes.create') }}" class="btn btn-primary">
                                        <i class="ti ti-plus me-1"></i> Add New Attribute
                                    </a>
                                @endcan
                            </div>
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter --}}
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="searchInput"
                                            placeholder="Search by name or slug..." value="{{ request('search') }}">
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
                                                <i class="ti ti-filter me-1"></i> Status
                                            </button>
                                            <ul class="dropdown-menu" id="statusFilter">
                                                <li><a class="dropdown-item" href="#" data-status="">All</a></li>
                                                <li><a class="dropdown-item" href="#" data-status="active">Active</a></li>
                                                <li><a class="dropdown-item" href="#" data-status="inactive">Inactive</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="ti ti-circle-check me-1"></i> Approval
                                            </button>
                                            <ul class="dropdown-menu" id="approvalFilter">
                                                <li><a class="dropdown-item" href="#" data-approval="">All</a></li>
                                                <li><a class="dropdown-item" href="#" data-approval="approved">Approved</a></li>
                                                <li><a class="dropdown-item" href="#" data-approval="pending">Pending</a></li>
                                                <li><a class="dropdown-item" href="#" data-approval="rejected">Rejected</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="ti ti-typography"></i> Type
                                            </button>
                                            <ul class="dropdown-menu" id="typeFilter">
                                                <li><a class="dropdown-item" href="#" data-type="">All Types</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="text">Text</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="textarea">Textarea</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="number">Number</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="select">Select</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="multiselect">Multi-Select</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="checkbox">Checkbox</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="radio">Radio</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="date">Date</a></li>
                                                <li><a class="dropdown-item" href="#" data-type="color">Color</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="ti ti-filter me-1"></i> Filterable
                                            </button>
                                            <ul class="dropdown-menu" id="filterableFilter">
                                                <li><a class="dropdown-item" href="#" data-filterable="">All</a></li>
                                                <li><a class="dropdown-item" href="#" data-filterable="true">Filterable</a></li>
                                                <li><a class="dropdown-item" href="#" data-filterable="false">Not Filterable</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="ti ti-star me-1"></i> Required
                                            </button>
                                            <ul class="dropdown-menu" id="requiredFilter">
                                                <li><a class="dropdown-item" href="#" data-required="">All</a></li>
                                                <li><a class="dropdown-item" href="#" data-required="true">Required</a></li>
                                                <li><a class="dropdown-item" href="#" data-required="false">Optional</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="ti ti-folder me-1"></i> Group
                                            </button>
                                            <ul class="dropdown-menu" id="groupFilter">
                                                <li><a class="dropdown-item" href="#" data-group="">All Groups</a></li>
                                                @foreach($groups as $group)
                                                    <li><a class="dropdown-item" href="#" data-group="{{ $group->id }}">{{ $group->name }}</a></li>
                                                @endforeach
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="ti ti-arrows-sort me-1"></i> Sort By
                                            </button>
                                            <ul class="dropdown-menu" id="sortFilter">
                                                <li><a class="dropdown-item" href="#" data-sort="order">Default Order</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="name">Name (A-Z)</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="type">Type</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="usage_count">Most Used</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="created_at">Newest First</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Bulk Actions --}}
                            @canany(['edit_attributes', 'delete_attributes'])
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="btn-group flex-wrap gap-2">
                                            @can('edit_attributes')
                                                <button type="button" class="btn btn-outline-success btn-sm" onclick="bulkAction('activate')">
                                                    <i class="ti ti-check"></i> Activate Selected
                                                </button>
                                                <button type="button" class="btn btn-outline-warning btn-sm" onclick="bulkAction('deactivate')">
                                                    <i class="ti ti-x"></i> Deactivate Selected
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="bulkAction('feature')">
                                                    <i class="ti ti-star"></i> Mark as Featured
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="bulkAction('unfeature')">
                                                    <i class="ti ti-star-off"></i> Remove Featured
                                                </button>
                                                <button type="button" class="btn btn-outline-info btn-sm" onclick="bulkAction('filterable')">
                                                    <i class="ti ti-filter"></i> Make Filterable
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="bulkAction('unfilterable')">
                                                    <i class="ti ti-filter-off"></i> Make Unfilterable
                                                </button>
                                                <button type="button" class="btn btn-outline-success btn-sm" onclick="bulkAction('approve')">
                                                    <i class="ti ti-circle-check"></i> Approve Selected
                                                </button>
                                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="bulkAction('reject')">
                                                    <i class="ti ti-circle-x"></i> Reject Selected
                                                </button>
                                            @endcan
                                            @can('delete_attributes')
                                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="bulkAction('delete')">
                                                    <i class="ti ti-trash"></i> Delete Selected
                                                </button>
                                            @endcan
                                        </div>
                                    </div>
                                </div>
                            @endcanany

                            {{-- Attributes Table Container --}}
                            <div id="attributesTableContainer">
                                @include('admin.pages.attributes.partials.attributes-table', compact('attributes'))
                            </div>

                            {{-- Pagination Container --}}
                            <div id="paginationContainer" class="mt-3">
                                {{ $attributes->appends(request()->query())->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Delete Form --}}
    <form id="deleteForm" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>

    {{-- Bulk Action Form --}}
    <form id="bulkActionForm" method="POST" action="{{ route('admin.attributes.bulk-action') }}" style="display: none;">
        @csrf
        <input type="hidden" name="action" id="bulkAction">
        <input type="hidden" name="attribute_ids" id="bulkAttributeIds">
    </form>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <span hidden id="phase1-1f9e27d2259b" data-v0="{{ request('search') }}" data-v1="{{ request('status') }}" data-v2="{{ request('approval_status') }}" data-v3="{{ request('type') }}" data-v4="{{ request('group_id') }}" data-v5="{{ request('is_filterable') }}" data-v6="{{ request('is_required') }}" data-v7="{{ request('sort_by', 'order') }}" data-v8="{{ route("admin.attributes.index") }}" data-v9="{{ url("admin/attributes") }}" data-v10="{{ csrf_token() }}" data-v11="{{ url("admin/attributes") }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/admin-pages-attributes-index-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-attributes-index-5c33ed985d.css') }}?v=5c33ed985d">
@endpush