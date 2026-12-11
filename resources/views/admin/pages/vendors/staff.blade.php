{{-- resources/views/admin/pages/vendors/staff.blade.php --}}

@extends('management.layouts.app')

@section('title', 'Staff Members - ' . $shop->shop_name)

@section('content')
    <div class="page-content">
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Staff Members</h4>
                    <p class="text-muted mb-0">{{ $shop->shop_name }}</p>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.vendors.index') }}">Vendors</a></li>
                        <li class="breadcrumb-item"><a
                                href="{{ route('admin.vendors.show', $shop->id) }}">{{ $shop->shop_name }}</a></li>
                        <li class="breadcrumb-item active">Staff</li>
                    </ol>
                </div>
            </div>

            {{-- Statistics Cards - 4 Boxes --}}
            <div class="row">
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Total Staff</h5>
                                    <h3 class="mb-0 fw-bold">{{ $stats['total'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-primary-subtle rounded-circle p-2">
                                    <i class="ti ti-users fs-24 text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Active</h5>
                                    <h3 class="mb-0 fw-bold text-success">{{ $stats['active'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-success-subtle rounded-circle p-2">
                                    <i class="ti ti-circle-check fs-24 text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Inactive</h5>
                                    <h3 class="mb-0 fw-bold text-danger">{{ $stats['inactive'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-danger-subtle rounded-circle p-2">
                                    <i class="ti ti-circle-x fs-24 text-danger"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Roles</h5>
                                    <h3 class="mb-0 fw-bold text-warning">{{ $stats['roles'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-warning-subtle rounded-circle p-2">
                                    <i class="ti ti-briefcase fs-24 text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title">Staff Management</h3>
                            <div>
                                <a href="{{ route('admin.vendors.show', $shop->id) }}" class="btn btn-secondary me-2">
                                    <i class="ti ti-arrow-left"></i> Back to Shop
                                </a>
                                @can('create_staff')
                                    <a href="{{ route('admin.vendors.staff.create', $shop->id) }}" class="btn btn-primary">
                                        <i class="ti ti-plus me-1"></i> Add New Staff
                                    </a>
                                @endcan
                            </div>
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter --}}
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <form action="{{ route('admin.vendors.staff', $shop->id) }}" method="GET"
                                        class="d-flex gap-2" id="searchForm">
                                        <input type="text" name="search" class="form-control" id="searchInput"
                                            placeholder="Search by name or email..." value="{{ request('search') }}">
                                        <button type="submit" class="btn btn-primary" id="searchBtn">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        @if (request('search'))
                                            <a href="{{ route('admin.vendors.staff', $shop->id) }}"
                                                class="btn btn-secondary" id="clearSearch">Clear</a>
                                        @endif
                                    </form>
                                </div>
                                <div class="col-md-6 text-end">
                                    <div class="btn-group me-2">
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                            data-bs-toggle="dropdown">
                                            Filter by Role
                                        </button>
                                        <ul class="dropdown-menu" id="roleFilter">
                                            <li><a class="dropdown-item {{ !request('role') ? 'active' : '' }}"
                                                    href="#" data-role="">All Roles</a></li>
                                            <li><a class="dropdown-item {{ request('role') == 'vendor' ? 'active' : '' }}"
                                                    href="#" data-role="vendor">Vendor</a></li>
                                            <li><a class="dropdown-item {{ request('role') == 'store_owner' ? 'active' : '' }}"
                                                    href="#" data-role="store_owner">Store Owner</a></li>
                                            <li><a class="dropdown-item {{ request('role') == 'manager' ? 'active' : '' }}"
                                                    href="#" data-role="manager">Manager</a></li>
                                            <li><a class="dropdown-item {{ request('role') == 'inventory' ? 'active' : '' }}"
                                                    href="#" data-role="inventory">Inventory</a></li>
                                            <li><a class="dropdown-item {{ request('role') == 'fulfillment' ? 'active' : '' }}"
                                                    href="#" data-role="fulfillment">Fulfillment</a></li>
                                            <li><a class="dropdown-item {{ request('role') == 'support' ? 'active' : '' }}"
                                                    href="#" data-role="support">Support</a></li>
                                            <li><a class="dropdown-item {{ request('role') == 'staff' ? 'active' : '' }}"
                                                    href="#" data-role="staff">Staff</a></li>
                                        </ul>
                                    </div>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                            data-bs-toggle="dropdown">
                                            Filter by Status
                                        </button>
                                        <ul class="dropdown-menu" id="statusFilter">
                                            <li><a class="dropdown-item {{ !request('status') ? 'active' : '' }}"
                                                    href="#" data-status="">All</a></li>
                                            <li><a class="dropdown-item {{ request('status') == 'active' ? 'active' : '' }}"
                                                    href="#" data-status="active">Active</a></li>
                                            <li><a class="dropdown-item {{ request('status') == 'inactive' ? 'active' : '' }}"
                                                    href="#" data-status="inactive">Inactive</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            {{-- Bulk Actions --}}
                            @canany(['activate_staff', 'deactivate_staff', 'delete_staff'])
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="btn-group">
                                            @can('activate_staff')
                                                <button type="button" class="btn btn-outline-success btn-sm"
                                                    onclick="bulkAction('activate')">
                                                    <i class="ti ti-check"></i> Activate Selected
                                                </button>
                                            @endcan
                                            @can('deactivate_staff')
                                                <button type="button" class="btn btn-outline-warning btn-sm"
                                                    onclick="bulkAction('deactivate')">
                                                    <i class="ti ti-x"></i> Deactivate Selected
                                                </button>
                                            @endcan
                                            @can('delete_staff')
                                                <button type="button" class="btn btn-outline-danger btn-sm"
                                                    onclick="bulkAction('delete')">
                                                    <i class="ti ti-trash"></i> Delete Selected
                                                </button>
                                            @endcan
                                        </div>
                                    </div>
                                </div>
                            @endcanany

                            {{-- Staff Table --}}
                            <div class="table-responsive" id="staffTableContainer">
                                @include('admin.pages.vendors.partials.staff-table', [
                                    'staffMembers' => $staffMembers,
                                ])
                            </div>

                            {{-- Pagination --}}
                            <div class="mt-3" id="paginationContainer">
                                <div class="d-flex justify-content-end">
                                    {{ $staffMembers->appends(request()->query())->links('pagination::bootstrap-5') }}
                                </div>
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

    {{-- Status Form --}}
    <form id="statusForm" method="POST" style="display: none;">
        @csrf
    </form>

    {{-- Bulk Action Form --}}
    <form id="bulkActionForm" method="POST" action="{{ route('admin.vendors.staff.bulk-action', $shop->id) }}"
        style="display: none;">
        @csrf
        <input type="hidden" name="action" id="bulkAction">
        <input type="hidden" name="staff_ids" id="bulkStaffIds">
    </form>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('adminpanel/assets/js/pages/update4-admin-pages-vendors-staff-3.js') }}?v=c9cdba0e7d"
        data-u4-0="{{ json_encode((request('search')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode((request('role')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode((request('status')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode(((int) request('page', 1)), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-4="{{ json_encode((route('admin.vendors.staff', $shop->id)), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-5="{{ json_encode((url('admin/vendors/staff')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-6="{{ json_encode((url('admin/vendors/staff')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-7="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-8="{{ json_encode((url('admin/vendors/staff')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-9="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-10="{{ json_encode((url('admin/vendors/staff')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-vendors-staff-4a6288dc11.css') }}?v=4a6288dc11">
@endpush
