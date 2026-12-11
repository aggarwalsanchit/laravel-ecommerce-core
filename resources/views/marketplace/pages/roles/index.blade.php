{{-- resources/views/vendor/roles/index.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Roles')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Roles</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Roles</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title">Role Management</h3>
                            @php $vendor = Auth::guard('vendor')->user(); @endphp
                            @if ($vendor->can('create_roles'))
                                <a href="{{ route('vendor.roles.create') }}" class="btn btn-primary">
                                    <i class="ti ti-plus me-1"></i> Add New Role
                                </a>
                            @endif
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter --}}
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <form id="searchForm" class="d-flex gap-2">
                                        <input type="text" name="search" class="form-control" id="searchInput"
                                            placeholder="Search by role name..." value="{{ request('search') }}">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="clearSearch"
                                            style="display: none;">
                                            Clear
                                        </button>
                                    </form>
                                </div>

                            </div>

                            {{-- Bulk Actions --}}
                            @if ($vendor->can('delete_roles'))
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-danger btn-sm"
                                                onclick="bulkAction('delete')">
                                                <i class="ti ti-trash"></i> Delete Selected
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="table-responsive" id="rolesTableContainer">
                                @include('marketplace.pages.roles.partials.roles-table', [
                                    'roles' => $roles,
                                ])
                            </div>

                            <div class="card-footer" id="paginationContainer">
                                <div class="d-flex justify-content-end">
                                    {{ $roles->appends(request()->query())->links('pagination::bootstrap-5') }}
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
        <form id="bulkActionForm" method="POST" action="{{ route('vendor.roles.bulk-action') }}" style="display: none;">
            @csrf
            <input type="hidden" name="action" id="bulkAction">
            <input type="hidden" name="role_ids" id="bulkRoleIds">
        </form>
    @endsection

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <span hidden id="phase1-cf4085e8bfa3" data-v0="{{ request('search') }}" data-v1="{{ request('guard') }}" data-v2="{{ route('vendor.roles.index') }}" data-v3="{{ url('marketplace/roles') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-roles-index-phase1-1.js') }}?v=phase1-1"></script>
    @endpush
