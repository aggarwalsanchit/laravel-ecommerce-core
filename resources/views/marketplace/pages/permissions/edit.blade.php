{{-- resources/views/marketplace/permissions/edit.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Edit Permission')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Edit Permission</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('vendor.permissions.index') }}">Permissions</a></li>
                        <li class="breadcrumb-item active">Edit Permission</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-header border-bottom border-dashed">
                            <h4 class="card-title">Edit Permission</h4>
                            <p class="text-muted mb-0">Update permission name following the format: "action module"</p>
                        </div>
                        <div class="card-body">
                            <form id="permissionForm">
                                @csrf
                                @method('PUT')

                                <div class="mb-4">
                                    <label for="name" class="form-label">Permission Name <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="ti ti-lock"></i>
                                        </span>
                                        <input type="text" class="form-control form-control-lg" id="name"
                                            name="name" value="{{ $permission->name }}" autofocus>
                                    </div>
                                    <small class="text-muted">
                                        <i class="ti ti-info-circle me-1"></i>
                                        Format: "action module" (e.g., "view users", "create posts", "delete roles")
                                    </small>
                                    <div class="invalid-feedback" id="name-error"></div>
                                </div>

                                <div class="alert alert-warning">
                                    <i class="ti ti-alert-triangle me-2"></i>
                                    <strong>Warning:</strong> Changing a permission name will affect all roles that have
                                    this permission.
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <a href="{{ route('vendor.permissions.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-edit me-1"></i> Update Permission
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <span hidden id="phase1-a6dcc1652120" data-v0="{{ route('vendor.permissions.update', $permission->id) }}" data-v1="{{ route('vendor.permissions.index') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-permissions-edit-phase1-1.js') }}?v=phase1-1"></script>
@endpush
