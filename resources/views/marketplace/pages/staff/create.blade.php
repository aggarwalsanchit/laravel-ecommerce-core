{{-- resources/views/marketplace/pages/staff/create.blade.php --}}

@extends('management.layouts.app')

@section('title', 'Create Staff')

@section('content')
    <!-- ============================================================== -->
    <!-- Start Page Content here -->
    <!-- ============================================================== -->

    <div class="page-content">

        <!-- Start Content-->
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Create New Staff</h4>
                </div>

                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('vendor.staff.index') }}">Staff</a></li>
                        <li class="breadcrumb-item active">Create Staff</li>
                    </ol>
                </div>
            </div>

            <form id="staffForm" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Personal Information</h4>
                                <p class="text-muted mb-0">Enter the staff member's basic information and contact details.
                                </p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">Full Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="name" name="name"
                                                placeholder="Enter full name">
                                            <div class="invalid-feedback" id="name-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email Address <span
                                                    class="text-danger">*</span></label>
                                            <input type="email" class="form-control" id="email" name="email"
                                                placeholder="Enter email address">
                                            <div class="invalid-feedback" id="email-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="password" class="form-label">Password <span
                                                    class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="password" name="password"
                                                    placeholder="Enter password">
                                                <button class="btn btn-outline-secondary" type="button"
                                                    id="togglePassword">
                                                    <i class="ti ti-eye"></i>
                                                </button>
                                            </div>
                                            <div class="invalid-feedback" id="password-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="password_confirmation" class="form-label">Confirm Password <span
                                                    class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="password_confirmation"
                                                    name="password_confirmation" placeholder="Confirm password">
                                                <button class="btn btn-outline-secondary" type="button"
                                                    id="toggleConfirmPassword">
                                                    <i class="ti ti-eye"></i>
                                                </button>
                                            </div>
                                            <div class="invalid-feedback" id="password_confirmation-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="is_active" class="form-label">Status</label>
                                            <select class="form-select" id="is_active" name="is_active">
                                                <option value="1" selected>Active</option>
                                                <option value="0">Inactive</option>
                                            </select>
                                            <div class="invalid-feedback" id="is_active-error"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Address Information</h4>
                                <p class="text-muted mb-0">Enter the staff member's address and location details.</p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="mb-3">
                                            <label for="address" class="form-label">Street Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="2" placeholder="Enter street address"></textarea>
                                            <div class="invalid-feedback" id="address-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="country_id" class="form-label">Country</label>
                                            <select class="form-select" id="country_id" name="country_id"
                                                style="width: 100%;">
                                                <option value="">Select Country</option>
                                                @foreach ($countries as $country)
                                                    <option value="{{ $country->id }}"
                                                        data-phone-code="{{ $country->phonecode }}">
                                                        {{ $country->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="invalid-feedback" id="country_id-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="phone_code" class="form-label">Phone Code</label>
                                            <input type="text" class="form-control" id="phone_code" name="phone_code"
                                                value="" readonly placeholder="Code will auto-populate">
                                            <div class="invalid-feedback" id="phone_code-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="text" class="form-control" id="phone" name="phone"
                                                placeholder="Enter phone number">
                                            <div class="invalid-feedback" id="phone-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="state_id" class="form-label">State/Province</label>
                                            <select class="form-select" id="state_id" name="state_id"
                                                style="width: 100%;">
                                                <option value="">Select State</option>
                                            </select>
                                            <div class="invalid-feedback" id="state_id-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="city" class="form-label">City</label>
                                            <input type="text" class="form-control" id="city" name="city"
                                                placeholder="Enter city name">
                                            <div class="invalid-feedback" id="city-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="postal_code" class="form-label">Postal/ZIP Code</label>
                                            <input type="text" class="form-control" id="postal_code"
                                                name="postal_code" placeholder="Enter postal code">
                                            <div class="invalid-feedback" id="postal_code-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="birth_date" class="form-label">Birth Date</label>
                                            <input type="date" class="form-control" id="birth_date" name="birth_date"
                                                max="{{ date('Y-m-d') }}">
                                            <div class="invalid-feedback" id="birth_date-error"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Role Assignment</h4>
                                <p class="text-muted mb-0">Assign a role to determine staff permissions in the system.</p>
                            </div>
                            <div class="card-body">
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label for="role" class="form-label">Select Role <span
                                                class="text-danger">*</span></label>
                                        <select name="role" class="form-select" required>

                                            <option value="">Select Staff Role</option>

                                            @foreach ($roles as $role)

                                                <option value="{{ $role->name }}"
                                                    {{ old('role', $staffRole ?? '') === $role->name
                                                        ? 'selected'
                                                        : '' }}>

                                                    {{ ucwords(str_replace('_', ' ', $role->name)) }}

                                                </option>

                                            @endforeach

                                        </select>
                                        <div class="invalid-feedback" id="role-error"></div>
                                    </div>

                                    <!-- Role Permissions Preview -->
                                    <div class="mt-3" id="permissionsPreview" style="display: none;">
                                        <div class="alert alert-info">
                                            <h6 class="mb-2"><i class="ti ti-shield me-1"></i> Role Permissions</h6>
                                            <div id="permissionsList" class="d-flex flex-wrap gap-1"></div>
                                        </div>
                                    </div>

                                    <div class="alert alert-warning mt-3">
                                        <i class="ti ti-info-circle me-1"></i>
                                        <small>Note: Permissions are controlled through roles. Assigning a role will give
                                            the staff member all associated permissions.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Profile Picture</h4>
                                <p class="text-muted mb-0">Upload a profile picture for the staff member (optional).</p>
                            </div>
                            <div class="card-body">
                                <div class="col-12">
                                    <div class="text-center mb-3">
                                        <div id="avatarPreview" class="mb-3">
                                            <img id="preview"
                                                src="https://ui-avatars.com/api/?name=Staff&background=0D6EFD&color=fff&size=100"
                                                class="rounded-circle"
                                                style="width: 100px; height: 100px; object-fit: cover;">
                                        </div>
                                        <div class="mb-3">
                                            <input type="file" class="form-control" id="avatar" name="avatar"
                                                accept="image/*">
                                            <small class="text-muted">Allowed: jpeg, png, jpg, gif. Max 2MB</small>
                                            <div class="invalid-feedback" id="avatar-error"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-footer border-top border-dashed text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('vendor.staff.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-plus me-1"></i> Create Staff
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        </div> <!-- container -->
    </div> <!-- page-content -->
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <span hidden id="phase1-9aca105923a0" data-v0="{{ route('vendor.staff.store') }}" data-v1="{{ route('vendor.staff.index') }}"></span>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-pages-staff-create-phase1-1.js') }}?v=phase1-1"></script>
@endpush

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-staff-create-d250850609.css') }}?v=d250850609">
@endpush
