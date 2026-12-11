{{-- resources/views/marketplace/pages/staff/index.blade.php --}}

@extends('management.layouts.app')

@section('title', 'Staff Management')

@section('content')
    <!-- ============================================================== -->
    <!-- Start Page Content here -->
    <!-- ============================================================== -->

    <div class="page-content">

        <!-- Start Content-->
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Staff Management</h4>
                </div>

                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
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
                                    <h5 class="text-muted fs-13 text-uppercase">Active Staff</h5>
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
                                    <h5 class="text-muted fs-13 text-uppercase">Inactive Staff</h5>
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
                                    <h5 class="text-muted fs-13 text-uppercase">Total Roles</h5>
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
                           @php
                                $vendor = Auth::guard('vendor')->user();

                                $canManageStaff = $vendor->is_owner &&
                                    $vendor->hasRole('store_owner', 'vendor') &&
                                    $vendor->is_active &&
                                    $vendor->shop?->account_status === 'verified';
                            @endphp
                            @if ($canManageStaff && $vendor->can('create_staff'))
                                <a href="{{ route('vendor.staff.create') }}"
                                    class="btn btn-primary">

                                    <i class="ti ti-plus me-1"></i> Add New Staff

                                </a>
                            @endif
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter --}}
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <form action="{{ route('vendor.staff.index') }}" method="GET" class="d-flex gap-2"
                                        id="searchForm">
                                        <input type="text" name="search" class="form-control" id="searchInput"
                                            placeholder="Search by name or email..." value="{{ request('search') }}">
                                        <button type="submit" class="btn btn-primary" id="searchBtn">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        @if (request('search'))
                                            <a href="{{ route('vendor.staff.index') }}" class="btn btn-secondary"
                                                id="clearSearch">Clear</a>
                                        @endif
                                    </form>
                                </div>
                                <div class="col-md-6 text-end">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                            data-bs-toggle="dropdown">
                                            Filter by Role
                                        </button>
                                        <ul class="dropdown-menu" id="roleFilter">
                                            <li><a class="dropdown-item {{ !request('role') ? 'active' : '' }}"
                                                    href="#" data-role="">All Users</a></li>
                                            @foreach ($roles ?? [] as $role)
                                                <li><a class="dropdown-item {{ request('role') == $role->name ? 'active' : '' }}"
                                                        href="#"
                                                        data-role="{{ $role->name }}">{{ $role->name }}</a></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="btn-group ms-2">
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

                            @if (
                                $canManageStaff &&
                                (
                                    $vendor->can('edit_staff') ||
                                    $vendor->can('delete_staff')
                                )
                            )
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="btn-group">

                                            @if ($vendor->can('edit_staff'))

                                                <button type="button"
                                                    class="btn btn-outline-success btn-sm"
                                                    onclick="bulkAction('activate')">

                                                    <i class="ti ti-check"></i>
                                                    Activate Selected

                                                </button>

                                                <button type="button"
                                                    class="btn btn-outline-warning btn-sm"
                                                    onclick="bulkAction('deactivate')">

                                                    <i class="ti ti-x"></i>
                                                    Deactivate Selected

                                                </button>

                                            @endif

                                            @if ($vendor->can('delete_staff'))

                                                <button type="button"
                                                    class="btn btn-outline-danger btn-sm"
                                                    onclick="bulkAction('delete')">

                                                    <i class="ti ti-trash"></i>
                                                    Delete Selected

                                                </button>

                                            @endif

                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Staff Table --}}
                            <div class="table-responsive" id="staffTableContainer">
                                @include('marketplace.pages.staff.partials.staff-table', [
                                    'staffs' => $staffs,
                                ])
                            </div>

                            {{-- Pagination --}}
                            <div class="mt-3" id="paginationContainer">
                                <div class="d-flex justify-content-end">
                                    {{ $staffs->appends(request()->query())->links('pagination::bootstrap-5') }}
                                </div>
                            </div>
                    </div>
                </div>
            </div>
        </div>

    </div> <!-- container -->
</div> <!-- page-content -->

{{-- Delete Form --}}
<form id="deleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

{{-- Activate/Deactivate Form --}}
<form id="statusForm" method="POST" style="display: none;">
    @csrf
</form>

{{-- Bulk Action Form --}}
<form id="bulkActionForm" method="POST" action="{{ route('vendor.staff.bulk-action') }}" style="display: none;">
    @csrf
    <input type="hidden" name="action" id="bulkAction">
    <input type="hidden" name="staff_ids" id="bulkStaffIds">
</form>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('adminpanel/assets/js/pages/update4-marketplace-pages-staff-index-3.js') }}?v=da36849e4b"
        data-u4-0="{{ json_encode((request('search')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode((request('role')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode((request('status')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode(((int) request('page', 1)), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-4="{{ json_encode((route('vendor.staff.index')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-5="{{ json_encode((route('vendor.staff.index')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-6="{{ json_encode((url('vendor/staff')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-7="{{ json_encode((url('vendor/staff')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-staff-index-869444dab8.css') }}?v=869444dab8">
@endpush
