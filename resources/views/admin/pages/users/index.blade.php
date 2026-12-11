{{-- resources/views/admin/pages/users/index.blade.php --}}

@extends('management.layouts.app')

@section('title', ($websiteSettings->website_name ?? 'Boron') . ' - Users')

@section('content')
    <!-- ============================================================== -->
    <!-- Start Page Content here -->
    <!-- ============================================================== -->

    <div class="page-content">

        <!-- Start Content-->
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Users</h4>
                </div>

                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a
                                href="{{ route('admin.dashboard') }}">{{ $websiteSettings->website_name ?? 'Boron' }}</a>
                        </li>
                        <li class="breadcrumb-item active">Users</li>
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
                                    <h5 class="text-muted fs-13 text-uppercase">Total Users</h5>
                                    <h3 class="mb-0 fw-bold" data-phase1-stat="total">{{ $stats['total'] ?? 0 }}</h3>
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
                                    <h5 class="text-muted fs-13 text-uppercase">Active Users</h5>
                                    <h3 class="mb-0 fw-bold text-success" data-phase1-stat="active">{{ $stats['active'] ?? 0 }}</h3>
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
                                    <h5 class="text-muted fs-13 text-uppercase">Inactive Users</h5>
                                    <h3 class="mb-0 fw-bold text-danger" data-phase1-stat="inactive">{{ $stats['inactive'] ?? 0 }}</h3>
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
                                    <h3 class="mb-0 fw-bold text-warning" data-phase1-stat="roles">{{ $stats['roles'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-warning-subtle rounded-circle p-2">
                                    <i class="ti ti-shield fs-24 text-warning"></i>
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
                            <h3 class="card-title">User Management</h3>
                            @php $admin = Auth::guard('admin')->user(); @endphp
                            @if ($admin->can('create_users'))
                                <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                                    <i class="ti ti-plus me-1"></i> Add New User
                                </a>
                            @endif
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter: matches Roles and Permissions pages --}}
                            <form method="GET" action="{{ route('admin.users.index') }}" id="searchForm" class="row mb-3 gy-2">
                                <input type="hidden" name="role" id="roleFilter" value="{{ request('role') }}">
                                <input type="hidden" name="status" id="statusFilter" value="{{ request('status') }}">
                                <div class="col-md-6">
                                    <div class="d-flex gap-2">
                                        <input type="text" name="search" class="form-control" id="searchInput"
                                            placeholder="Search by name, email or phone..." value="{{ request('search') }}">
                                        <button type="submit" class="btn btn-primary" aria-label="Search">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="clearSearch"
                                            @if (!request()->filled('search')) style="display: none;" @endif>Clear</button>
                                    </div>
                                </div>
                                <div class="col-md-6 text-md-end">
                                    <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                                {{ request()->filled('role') ? request('role') : 'Filter by Role' }}
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><button type="button" class="dropdown-item {{ !request()->filled('role') ? 'active' : '' }}" data-user-role="">All Roles</button></li>
                                                @foreach ($roles as $role)
                                                    <li><button type="button" class="dropdown-item {{ request('role') === $role->name ? 'active' : '' }}" data-user-role="{{ $role->name }}">{{ $role->name }}</button></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                                {{ request()->filled('status') ? ucfirst(request('status')) : 'Filter by Status' }}
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                @foreach (['' => 'All Statuses', 'active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                                                    <li><button type="button" class="dropdown-item {{ request('status', '') === $value ? 'active' : '' }}" data-user-status="{{ $value }}">{{ $label }}</button></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            {{-- Bulk Actions --}}
                            @if ($admin->can('activate_users') || $admin->can('deactivate_users') || $admin->can('delete_users'))
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="btn-group">
                                            @if ($admin->can('activate_users'))
                                                <button type="button" class="btn btn-outline-success btn-sm"
                                                    onclick="bulkAction('activate')">
                                                    <i class="ti ti-check"></i> Activate Selected
                                                </button>
                                            @endif
                                            @if ($admin->can('deactivate_users'))
                                                <button type="button" class="btn btn-outline-warning btn-sm"
                                                    onclick="bulkAction('deactivate')">
                                                    <i class="ti ti-x"></i> Deactivate Selected
                                                </button>
                                            @endif
                                            @if ($admin->can('delete_users'))
                                                <button type="button" class="btn btn-outline-danger btn-sm"
                                                    onclick="bulkAction('delete')">
                                                    <i class="ti ti-trash"></i> Delete Selected
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Users Table --}}
                            <div id="phase1UsersTable">
                                @include('admin.pages.users.partials.users-table', ['users' => $users])
                            </div>

                            {{-- Pagination --}}
                            <div class="card-footer" id="paginationContainer">
                                <div class="d-flex justify-content-end">
                                    {{ $users->appends(request()->query())->links('pagination::bootstrap-5') }}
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
    <form id="bulkActionForm" method="POST" action="{{ route('admin.users.bulk-action') }}" style="display: none;">
        @csrf
        <input type="hidden" name="action" id="bulkAction">
        <input type="hidden" name="user_ids" id="bulkUserIds">
    </form>
@endsection

@push('scripts')
    <span hidden id="phase1-4ca17e0b7145" data-v0="{{ url('admin/users') }}" data-v1="{{ url('admin/users') }}" data-v2="{{ url('admin/users') }}" data-v3="{{ url('admin/impersonate') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/admin-pages-users-index-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-users-index-940f3db2b0.css') }}?v=940f3db2b0">
@endpush
