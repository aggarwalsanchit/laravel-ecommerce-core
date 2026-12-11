@extends('management.layouts.app')

@section('title', 'Edit User')

@section('content')
    <!-- ============================================================== -->
    <!-- Start Page Content here -->
    <!-- ============================================================== -->

    <div class="page-content">

        <!-- Start Content-->
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Edit User</h4>
                </div>

                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
                        <li class="breadcrumb-item active">Edit User</li>
                    </ol>
                </div>
            </div>

            <form id="userForm" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="user_id" id="user_id" value="{{ $user->id }}">

                <div class="row">
                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Personal Information</h4>
                                <p class="text-muted mb-0">Edit the user's basic information and contact details.</p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">Full Name <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="name" name="name"
                                                placeholder="Enter full name" value="{{ old('name', $user->name) }}">
                                            <div class="invalid-feedback" id="name-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email Address <span
                                                    class="text-danger">*</span></label>
                                            <input type="email" class="form-control" id="email" name="email"
                                                placeholder="Enter email address" value="{{ old('email', $user->email) }}"
                                                readonly>
                                            <div class="invalid-feedback" id="email-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="is_active" class="form-label">Status</label>
                                            <select class="form-select" id="is_active" name="is_active">
                                                <option value="1"
                                                    {{ old('is_active', $user->is_active) == 1 ? 'selected' : '' }}>Active
                                                </option>
                                                <option value="0"
                                                    {{ old('is_active', $user->is_active) == 0 ? 'selected' : '' }}>Inactive
                                                </option>
                                            </select>
                                            <div class="invalid-feedback" id="is_active-error"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Change Password</h4>
                                <p class="text-muted mb-0">Leave password fields empty if you don't want to change the
                                    password.</p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="password" class="form-label">New Password</label>
                                            <input type="password" class="form-control" id="password" name="password"
                                                placeholder="Enter new password">
                                            <div class="invalid-feedback" id="password-error"></div>
                                            <small class="text-muted">Leave blank to keep current password</small>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="password_confirmation" class="form-label">Confirm New
                                                Password</label>
                                            <input type="password" class="form-control" id="password_confirmation"
                                                name="password_confirmation" placeholder="Confirm new password">
                                            <div class="invalid-feedback" id="password_confirmation-error"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Address Information</h4>
                                <p class="text-muted mb-0">Edit the user's address and location details.</p>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="mb-3">
                                            <label for="address" class="form-label">Street Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="2" placeholder="Enter street address">{{ old('address', $user->address) }}</textarea>
                                            <div class="invalid-feedback" id="address-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="country_id" class="form-label">Country </label>
                                            <select class="form-select" id="country_id" name="country_id"
                                                style="width: 100%;">
                                                <option value="">Select Country</option>
                                                @foreach ($countries as $country)
                                                    <option value="{{ $country->id }}"
                                                        data-phone-code="{{ $country->phonecode }}"
                                                        {{ old('country_id', $user->country_id) == $country->id ? 'selected' : '' }}>
                                                        {{ $country->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="phone_code" class="form-label">Phone Code</label>
                                            <input type="text" class="form-control" id="phone_code" name="phone_code"
                                                value="{{ old('phone_code', $user->phone_code) }}" readonly
                                                placeholder="Code will auto-populate">
                                            <div class="invalid-feedback" id="phone_code-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="phone" class="form-label">Phone Number</label>
                                            <input type="text" class="form-control" id="phone" name="phone"
                                                placeholder="Enter phone number"
                                                value="{{ old('phone', $user->phone) }}">
                                            <div class="invalid-feedback" id="phone-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="state_id" class="form-label">State/Province</label>
                                            <select class="form-select" id="state_id" name="state_id"
                                                style="width: 100%;">
                                                <option value="">Select State</option>
                                                @foreach ($states as $state)
                                                    <option value="{{ $state->id }}"
                                                        {{ old('state_id', $user->state_id) == $state->id ? 'selected' : '' }}>
                                                        {{ $state->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="invalid-feedback" id="state_id-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="city" class="form-label">City</label>
                                            <input type="text" class="form-control" id="city" name="city"
                                                placeholder="Enter city name" value="{{ old('city', $user->city) }}">
                                            <div class="invalid-feedback" id="city-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="postal_code" class="form-label">Postal/ZIP Code</label>
                                            <input type="text" class="form-control" id="postal_code"
                                                name="postal_code" placeholder="Enter postal code"
                                                value="{{ old('postal_code', $user->postal_code) }}">
                                            <div class="invalid-feedback" id="postal_code-error"></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mb-3">
                                            <label for="birth_date" class="form-label">Birth Date</label>
                                            <input type="date" class="form-control" id="birth_date" name="birth_date"
                                                value="{{ old('birth_date', $user->birth_date ? $user->birth_date->format('Y-m-d') : '') }}"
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
                                <p class="text-muted mb-0">Assign a role to determine user permissions in the system.</p>
                            </div>
                            <div class="card-body">
                                <div class="col-12">
                                    <div class="mb-3">
                                        <label for="role" class="form-label">Select Role <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="role" name="role">
                                            <option value="">-- Select Role --</option>
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->name }}"
                                                    data-permissions="{{ json_encode($role->permissions->pluck('name')) }}"
                                                    {{ old('role', $userRole) == $role->name ? 'selected' : '' }}>
                                                    {{ $role->name }}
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
                                        <small>Note: Permissions are controlled through roles. Changing the role will update
                                            user permissions accordingly.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header border-bottom border-dashed">
                                <h4 class="card-title">Profile Picture</h4>
                                <p class="text-muted mb-0">Upload a profile picture for the user (optional).</p>
                            </div>
                            <div class="card-body">
                                <div class="col-12">
                                    <div class="text-center mb-3">
                                        <div id="avatarPreview" class="mb-3">
                                            @if ($user->avatar)
                                                <img id="preview" src="{{ asset('storage/avatars/' . $user->avatar) }}"
                                                    class="rounded-circle"
                                                    style="width: 100px; height: 100px; object-fit: cover;">
                                            @else
                                                <div id="preview"
                                                    class="rounded-circle d-flex align-items-center justify-content-center bg-primary text-white"
                                                    style="width: 100px; height: 100px; font-size: 40px; font-weight: 500; margin: 0 auto;">
                                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div class="mb-3">
                                            <input type="file" class="form-control" id="avatar" name="avatar"
                                                accept="image/*">
                                            <small class="text-muted">Allowed: jpeg, png, jpg, gif. Max 2MB</small>
                                            <div class="invalid-feedback" id="avatar-error"></div>
                                        </div>
                                        @if ($user->avatar)
                                            <div class="form-check mt-2">
                                                <input type="checkbox" class="form-check-input" id="remove_avatar"
                                                    name="remove_avatar" value="1">
                                                <label class="form-check-label text-danger" for="remove_avatar">
                                                    <i class="ti ti-trash me-1"></i> Remove current avatar
                                                </label>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-footer border-top border-dashed text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.users.index') }}" class="btn btn-danger">
                                        <i class="ti ti-x me-1"></i> Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-edit me-1"></i> Update User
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
    <script src="{{ asset('adminpanel/assets/js/pages/update4-admin-pages-users-edit-4.js') }}?v=4363f79807"
        data-u4-0="{{ json_encode(($user->state_id !== null ? (int) $user->state_id : null), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode(($user->avatar
                                ? asset('storage/avatars/' . $user->avatar)
                                : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=0D6EFD&color=fff&size=100'), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode((urlencode($user->name)), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode((($user->avatar) ? asset('storage/avatars/' . $user->avatar) : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=0D6EFD&color=fff&size=100'), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-4="{{ json_encode((route('admin.users.update', $user->id)), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-5="{{ json_encode((route('admin.users.index')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-users-edit-5e8b92d613.css') }}?v=5e8b92d613">
@endpush
