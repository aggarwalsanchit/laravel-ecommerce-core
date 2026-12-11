{{-- resources/views/marketplace/auth/register.blade.php --}}

@extends('management.layouts.auth')

@section('title', 'Become a Seller')

@section('content')
    @php
        use App\Models\WebsiteSetting;
        use Illuminate\Support\Facades\Storage;

        $settings = WebsiteSetting::first();

        $logoLight = asset('dummy-admin-logo.webp');
        if ($settings && $settings->logo_light && Storage::disk('public')->exists($settings->logo_light)) {
            $logoLight = asset('storage/' . $settings->logo_light);
        }

        $logoDark = asset('dummy-admin-logo.webp');
        if ($settings && $settings->logo_dark && Storage::disk('public')->exists($settings->logo_dark)) {
            $logoDark = asset('storage/' . $settings->logo_dark);
        }

        $websiteName = $settings->website_name ?? 'Boron Marketplace';
    @endphp

    <div class="auth-bg d-flex min-vh-100 justify-content-center align-items-center py-5">
        <div class="row g-0 justify-content-center w-100 m-xxl-5 px-xxl-4 m-3">
            <div class="col-xl-6 col-lg-8 col-md-10">
                <div class="card overflow-hidden h-100 p-xxl-4 p-3 mb-0">
                    <div class="text-center">
                        <a href="{{ url('/') }}" class="auth-brand mb-3 d-inline-block">
                            <img src="{{ $logoLight }}" alt="{{ $websiteName }}" height="30" class="logo-light">
                            <img src="{{ $logoDark }}" alt="{{ $websiteName }}" height="30" class="logo-dark">
                        </a>
                        <h4 class="fw-semibold mb-2">Become a Seller</h4>
                        <p class="text-muted mb-4">Join {{ $websiteName }} marketplace and start selling your products</p>
                    </div>

                    <form id="vendorRegisterForm" class="text-start mb-3" method="POST"
                        action="{{ route('vendor.register.submit') }}" enctype="multipart/form-data">
                        @csrf
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <strong>Registration failed!</strong>

                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if (session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif
                        {{-- Personal Information --}}
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="name">Full Name <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="ti ti-user"></i></span>
                                    <input type="text" id="name" name="name"
                                        class="form-control @error('name') is-invalid @enderror"
                                        placeholder="Enter your full name" value="{{ old('name') }}" required>
                                </div>
                                <div class="invalid-feedback name-error d-none"></div>
                                @error('name')
                                    <div class="invalid-feedback d-block text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="email">Email Address <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="ti ti-mail"></i></span>
                                    <input type="email" id="email" name="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        placeholder="Enter your email address" value="{{ old('email') }}" required>
                                </div>
                                <div class="invalid-feedback email-error d-none"></div>
                                @error('email')
                                    <div class="invalid-feedback d-block text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="ti ti-lock"></i></span>
                                    <input type="password" id="password" name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        placeholder="Create a password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback password-error d-none"></div>
                                @error('password')
                                    <div class="invalid-feedback d-block text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="password_confirmation">Confirm Password <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="ti ti-lock"></i></span>
                                    <input type="password" id="password_confirmation" name="password_confirmation"
                                        class="form-control" placeholder="Confirm your password" required>
                                    <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback confirm-password-error d-none"></div>
                            </div>
                        </div>

                        {{-- Shop Information --}}
                        <div class="row mt-3">
                            <div class="col-12">
                                <h5 class="border-bottom pb-2 mb-3">Shop Information</h5>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="shop_name">Shop Name <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="ti ti-building-store"></i></span>
                                    <input type="text" id="shop_name" name="shop_name"
                                        class="form-control @error('shop_name') is-invalid @enderror"
                                        placeholder="Enter your shop/business name" value="{{ old('shop_name') }}"
                                        required>
                                </div>
                                <div class="invalid-feedback shop-name-error d-none"></div>
                                @error('shop_name')
                                    <div class="invalid-feedback d-block text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label class="form-label" for="shop_slug">Shop URL Slug</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">{{ url('/shop') }}/</span>
                                    <input type="text" id="shop_slug" name="shop_slug"
                                        class="form-control @error('shop_slug') is-invalid @enderror"
                                        placeholder="your-shop-name" value="{{ old('shop_slug') }}">
                                </div>
                                <small class="text-muted">Leave empty to auto-generate from shop name</small>
                                <div class="invalid-feedback shop-slug-error d-none"></div>
                                @error('shop_slug')
                                    <div class="invalid-feedback d-block text-danger mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Terms and Conditions - Fixed to same line --}}
                        <div class="mb-3 mt-4">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to all <a href="#!" class="link-dark text-decoration-underline">Terms &
                                        Conditions</a> and
                                    <a href="#!" class="link-dark text-decoration-underline">Seller Policies</a>
                                </label>
                            </div>
                            <div class="invalid-feedback terms-error d-none"></div>
                            @error('terms')
                                <div class="invalid-feedback d-block text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="ti ti-check"></i> Register as Seller
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <p class="text-muted mb-0">Already have a seller account?
                            <a href="{{ route('vendor.login') }}" class="fw-semibold text-primary">Login here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-auth-register-e123bc776e.css') }}?v=e123bc776e">
@endpush

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="{{ asset('adminpanel/assets/js/pages/marketplace-auth-register-b6f924a29e.js') }}?v=b6f924a29e"></script>
@endpush
