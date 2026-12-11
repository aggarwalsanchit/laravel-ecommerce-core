{{-- resources/views/vendor/permissions/create.blade.php --}}

@extends('management.layouts.app')

@section('title', 'Create Permissions')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Create Permissions</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('vendor.permissions.index') }}">Permissions</a></li>
                        <li class="breadcrumb-item active">Create Permissions</li>
                    </ol>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-header border-bottom border-dashed">
                            <h4 class="card-title">Permission Information</h4>
                            <p class="text-muted mb-0">Create new permissions. You can add multiple permissions at once
                                using comma separation.</p>
                        </div>
                        <div class="card-body">
                            <form id="permissionForm">
                                @csrf

                                <div class="mb-4">
                                    <label for="permissions" class="form-label">Permission Names <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="ti ti-lock"></i>
                                        </span>
                                        <textarea class="form-control form-control-lg" id="permissions" name="permissions" rows="4"
                                            placeholder="view_users, create_users, edit_users, delete_users&#10;view_roles, create_roles, edit_roles, delete_roles&#10;view_products, create_products, edit_products, delete_products"
                                            autofocus></textarea>
                                    </div>
                                    <small class="text-muted">
                                        <i class="ti ti-info-circle me-1"></i>
                                        Enter permissions separated by commas (e.g., "view_users, create_users, edit_users")
                                        <br>
                                        <strong>Note:</strong> Spaces will be automatically converted to underscores.
                                    </small>
                                    <div class="invalid-feedback" id="permissions-error"></div>
                                </div>

                                <div class="alert alert-info">
                                    <i class="ti ti-bulb me-2"></i>
                                    <strong>Examples (comma-separated):</strong>
                                    <div class="mt-2">
                                        <code>view_users, create_users, edit_users, delete_users</code><br>
                                        <code>view_roles, create_roles, edit_roles, delete_roles</code><br>
                                        <code>view_products, create_products, edit_products, delete_products</code><br>
                                        <code>view_orders, create_orders, edit_orders, delete_orders</code><br>
                                        <code>view categories, create categories, edit categories, delete categories</code>
                                        <span class="badge bg-warning ms-2">Will become: view_categories, create_categories,
                                            etc.</span>
                                    </div>
                                </div>

                                <div class="alert alert-warning">
                                    <i class="ti ti-alert-triangle me-2"></i>
                                    <strong>Note:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Spaces in permission names will be replaced with underscores</li>
                                        <li>Example: "view users" becomes "view_users"</li>
                                        <li>Duplicate permissions will be automatically handled</li>
                                        <li>Already existing permissions will be skipped</li>
                                    </ul>
                                </div>

                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <a href="{{ route('vendor.permissions.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-plus me-1"></i> Create Permissions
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
    <span hidden id="phase1-4fa73741cfe2" data-v0="{{ route('vendor.permissions.store') }}" data-v1="{{ route('vendor.permissions.index') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-permissions-create-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-permissions-create-025b49040d.css') }}?v=025b49040d">
@endpush
