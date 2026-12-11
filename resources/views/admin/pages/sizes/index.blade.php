{{-- resources/views/admin/pages/sizes/index.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Sizes')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Size Management</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Sizes</li>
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
                                    <h6 class="mb-0">Total Sizes</h6>
                                    <h2 class="mb-0">{{ $statistics['total'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-ruler panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Active Sizes</h6>
                                    <h2 class="mb-0">{{ $statistics['active'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-check panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Featured Sizes</h6>
                                    <h2 class="mb-0">{{ $statistics['featured'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-star panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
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

            {{-- Second Row - Gender Stats --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Men's Sizes</h6>
                                <h2 class="mb-0">{{ $statistics['men'] ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-pink text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Women's Sizes</h6>
                                <h2 class="mb-0">{{ $statistics['women'] ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-purple text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Unisex Sizes</h6>
                                <h2 class="mb-0">{{ $statistics['unisex'] ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-teal text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Kids Sizes</h6>
                                <h2 class="mb-0">{{ $statistics['kids'] ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h3 class="card-title mb-0">Size Management</h3>
                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.sizes.analytics') }}" class="btn btn-info">
                                    <i class="ti ti-chart-bar me-1"></i> Analytics
                                </a>
                                <a href="{{ route('admin.sizes.requests') }}" class="btn btn-success">
                                    <i class="ti ti-clipboard-list me-1"></i> Pending Requests
                                    @if (($statistics['pending'] ?? 0) > 0)
                                        <span class="badge bg-light text-dark ms-1">{{ $statistics['pending'] }}</span>
                                    @endif
                                </a>
                                @can('create_sizes')
                                    <a href="{{ route('admin.sizes.create') }}" class="btn btn-primary">
                                        <i class="ti ti-plus me-1"></i> Add New Size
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
                                            placeholder="Search by name, code or size..." value="{{ request('search') }}">
                                        <button class="btn btn-primary" type="button" id="searchBtn">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        <button class="btn btn-secondary" type="button" id="clearSearch"
                                            style="display: none;">
                                            <i class="ti ti-x"></i> Clear
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="d-flex gap-2 justify-content-end flex-wrap">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-filter me-1"></i> Status
                                            </button>
                                            <ul class="dropdown-menu" id="statusFilter">
                                                <li><a class="dropdown-item" href="#" data-status="">All</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-status="active">Active</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-status="inactive">Inactive</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-circle-check me-1"></i> Approval
                                            </button>
                                            <ul class="dropdown-menu" id="approvalFilter">
                                                <li><a class="dropdown-item" href="#" data-approval="">All</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-approval="approved">Approved</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-approval="pending">Pending</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-approval="rejected">Rejected</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-gender-male"></i> Gender
                                            </button>
                                            <ul class="dropdown-menu" id="genderFilter">
                                                <li><a class="dropdown-item" href="#" data-gender="">All</a></li>
                                                <li><a class="dropdown-item" href="#" data-gender="Men">Men</a>
                                                </li>
                                                <li><a class="dropdown-item" href="#" data-gender="Women">Women</a>
                                                </li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-gender="Unisex">Unisex</a></li>
                                                <li><a class="dropdown-item" href="#" data-gender="Kids">Kids</a>
                                                </li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-star me-1"></i> Featured
                                            </button>
                                            <ul class="dropdown-menu" id="featuredFilter">
                                                <li><a class="dropdown-item" href="#" data-featured="">All</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-featured="true">Featured</a></li>
                                                <li><a class="dropdown-item" href="#" data-featured="false">Not
                                                        Featured</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-arrows-sort me-1"></i> Sort By
                                            </button>
                                            <ul class="dropdown-menu" id="sortFilter">
                                                <li><a class="dropdown-item" href="#" data-sort="order">Default
                                                        Order</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="name">Name
                                                        (A-Z)</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="code">Code</a>
                                                </li>
                                                <li><a class="dropdown-item" href="#" data-sort="gender">Gender</a>
                                                </li>
                                                <li><a class="dropdown-item" href="#" data-sort="usage_count">Most
                                                        Used</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="created_at">Newest
                                                        First</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Bulk Actions --}}
                            @canany(['edit_sizes', 'delete_sizes'])
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="btn-group flex-wrap gap-2">
                                            @can('edit_sizes')
                                                <button type="button" class="btn btn-outline-success btn-sm"
                                                    onclick="bulkAction('activate')">
                                                    <i class="ti ti-check"></i> Activate Selected
                                                </button>
                                                <button type="button" class="btn btn-outline-warning btn-sm"
                                                    onclick="bulkAction('deactivate')">
                                                    <i class="ti ti-x"></i> Deactivate Selected
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm"
                                                    onclick="bulkAction('feature')">
                                                    <i class="ti ti-star"></i> Mark as Featured
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                                    onclick="bulkAction('unfeature')">
                                                    <i class="ti ti-star-off"></i> Remove Featured
                                                </button>
                                                <button type="button" class="btn btn-outline-info btn-sm"
                                                    onclick="bulkAction('popular')">
                                                    <i class="ti ti-flame"></i> Mark as Popular
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                                    onclick="bulkAction('unpopular')">
                                                    <i class="ti ti-flame-off"></i> Remove Popular
                                                </button>
                                                <button type="button" class="btn btn-outline-success btn-sm"
                                                    onclick="bulkAction('approve')">
                                                    <i class="ti ti-circle-check"></i> Approve Selected
                                                </button>
                                                <button type="button" class="btn btn-outline-danger btn-sm"
                                                    onclick="bulkAction('reject')">
                                                    <i class="ti ti-circle-x"></i> Reject Selected
                                                </button>
                                            @endcan
                                            @can('delete_sizes')
                                                <button type="button" class="btn btn-outline-danger btn-sm"
                                                    onclick="bulkAction('delete')">
                                                    <i class="ti ti-trash"></i> Delete Selected
                                                </button>
                                            @endcan
                                        </div>
                                    </div>
                                </div>
                            @endcanany

                            {{-- Sizes Table Container --}}
                            <div id="sizesTableContainer">
                                @include('admin.pages.sizes.partials.sizes-table', compact('sizes'))
                            </div>

                            {{-- Pagination Container --}}
                            <div id="paginationContainer" class="mt-3">
                                {{ $sizes->appends(request()->query())->links('pagination::bootstrap-5') }}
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
    <form id="bulkActionForm" method="POST" action="{{ route('admin.sizes.bulk-action') }}" style="display: none;">
        @csrf
        <input type="hidden" name="action" id="bulkAction">
        <input type="hidden" name="size_ids" id="bulkSizeIds">
    </form>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <span hidden id="phase1-4fe5456d2577" data-v0="{{ request('search') }}" data-v1="{{ request('status') }}" data-v2="{{ request('approval_status') }}" data-v3="{{ request('gender') }}" data-v4="{{ request('featured') }}" data-v5="{{ request('sort_by', 'order') }}" data-v6="{{ route('admin.sizes.index') }}" data-v7="{{ url('admin/sizes') }}" data-v8="{{ csrf_token() }}" data-v9="{{ url('admin/sizes') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/admin-pages-sizes-index-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-sizes-index-ffb53d096d.css') }}?v=ffb53d096d">
@endpush
