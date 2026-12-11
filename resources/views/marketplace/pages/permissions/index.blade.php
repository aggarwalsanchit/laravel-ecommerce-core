{{-- resources/views/marketplace/permissions/index.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Permissions')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Permissions</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Permissions</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title">Permission Management</h3>
                            @php $vendor = Auth::guard('vendor')->user(); @endphp
                            @if ($vendor->can('create_permissions'))
                                <a href="{{ route('vendor.permissions.create') }}" class="btn btn-primary">
                                    <i class="ti ti-plus me-1"></i> Add New Permission
                                </a>
                            @endif
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter --}}
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <form id="searchForm" class="d-flex gap-2">
                                        <input type="text" name="search" class="form-control" id="searchInput"
                                            placeholder="Search by permission name..." value="{{ request('search') }}">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="clearSearch"
                                            style="display: none;">
                                            Clear
                                        </button>
                                    </form>
                                </div>
                                <div class="col-md-6 text-end">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                            data-bs-toggle="dropdown">
                                            Filter by Module
                                        </button>
                                        <ul class="dropdown-menu" id="moduleFilter">
                                            <li><a class="dropdown-item" href="#" data-module="">All Modules</a></li>
                                            @foreach ($modules as $module)
                                                <li><a class="dropdown-item" href="#"
                                                        data-module="{{ $module }}">{{ ucfirst($module) }}</a></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            {{-- Bulk Actions --}}
                            @if ($vendor->can('delete_permissions'))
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

                            <div class="table-responsive" id="permissionsTableContainer">
                                @include('marketplace.pages.permissions.partials.permissions-table', [
                                    'permissions' => $permissions,
                                ])
                            </div>

                            <div class="card-footer" id="paginationContainer">
                                <div class="d-flex justify-content-end">
                                    {{ $permissions->appends(request()->query())->links('pagination::bootstrap-5') }}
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
        <form id="bulkActionForm" method="POST" action="{{ route('vendor.permissions.bulk-action') }}"
            style="display: none;">
            @csrf
            <input type="hidden" name="action" id="bulkAction">
            <input type="hidden" name="permission_ids" id="bulkPermissionIds">
        </form>
    @endsection

    @push('scripts')
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <span hidden id="phase1-622b0ff8a82f" data-v0="{{ request('search') }}" data-v1="{{ request('module') }}" data-v2="{{ route('vendor.permissions.index') }}" data-v3="{{ url('/marketplace/permissions') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-permissions-index-phase1-1.js') }}?v=phase1-1"></script>
    @endpush
