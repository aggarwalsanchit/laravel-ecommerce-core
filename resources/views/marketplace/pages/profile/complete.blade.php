{{-- resources/views/marketplace/pages/profile/complete.blade.php --}}

@extends('management.layouts.app')

@section('title', $verifiedProfile ? 'Business Profile & Documents' : 'Complete Your Store Profile')

@section('content')
<div class="page-content">
    <div class="page-container">
        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">{{ $verifiedProfile ? 'Business Profile & Documents' : 'Complete Your Store Profile' }}</h4>
                <p class="text-muted mb-0">{{ $verifiedProfile ? 'View and update your existing business details' : 'Provide your store details to start selling' }}</p>
            </div>
            <div class="text-end">
                <ol class="breadcrumb m-0 py-0">
                    <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                    @if($verifiedProfile)<li class="breadcrumb-item"><a href="{{ route('vendor.settings.edit') }}">Shop Settings</a></li>@endif
                    <li class="breadcrumb-item active">Business Profile</li>
                </ol>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12 mx-auto">
                <div class="card">
                    <div class="card-header border-bottom border-dashed">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="card-title">Store Information</h4>
                                <p class="text-muted mb-0">{{ $verifiedProfile ? 'Verified shop — bank and tax changes require admin review' : 'Complete all required fields to get verified' }}</p>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary fs-13">Profile Completion: <span
                                        id="completionPercentage">{{ $completionPercentage ?? 0 }}</span>%</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if($reviewDocuments->contains(fn($doc) => $doc->verification_status === 'rejected'))
                            <div class="alert alert-danger">
                                <strong>Documents require correction</strong>
                                @foreach($reviewDocuments->where('verification_status', 'rejected') as $rejectedDoc)
                                    <div class="mt-1"><strong>{{ $rejectedDoc->document_name }}:</strong> {{ $rejectedDoc->review_notes ?: 'Please upload a corrected document.' }}</div>
                                @endforeach
                                <div class="mt-2">Open the Documents tab and replace the rejected files. Each replacement will return to Pending.</div>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="bootstrap.Tab.getOrCreateInstance(document.getElementById('documents-tab')).show()">Review rejected documents</button>
                            </div>
                        @endif
                        @if($verifiedProfile)
                            <div class="alert alert-info">Your shop remains verified. Personal and shop details save normally. Bank and tax changes are reviewed before replacing active details. Accepted documents cannot be replaced.</div>
                        @endif
                        <form id="profileForm" method="POST" action="{{ route($verifiedProfile ? 'vendor.settings.business-profile.save' : 'vendor.profile.save-tab') }}"
                            enctype="multipart/form-data" novalidate>
                            @csrf
                            <input type="hidden" name="tab" id="currentTab" value="personal">

                            {{-- Progress Bar --}}
                            <div class="mb-4">
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-success" id="progressBar"
                                        style="width: {{ $completionPercentage ?? 0 }}%"></div>
                                </div>
                            </div>

                            {{-- Step Indicators --}}
                            <div class="d-flex justify-content-between mb-4 step-indicators">
                                <div class="step-item text-center flex-grow-1" data-tab="personal">
                                    <div class="step-circle">1</div>
                                    <div class="step-label">Personal</div>
                                </div>
                                <div class="step-line flex-grow-1"></div>
                                <div class="step-item text-center flex-grow-1" data-tab="shop">
                                    <div class="step-circle">2</div>
                                    <div class="step-label">Shop</div>
                                </div>
                                <div class="step-line flex-grow-1"></div>
                                <div class="step-item text-center flex-grow-1" data-tab="tax">
                                    <div class="step-circle">3</div>
                                    <div class="step-label">Tax</div>
                                </div>
                                <div class="step-line flex-grow-1"></div>
                                <div class="step-item text-center flex-grow-1" data-tab="bank">
                                    <div class="step-circle">4</div>
                                    <div class="step-label">Bank</div>
                                </div>
                                <div class="step-line flex-grow-1"></div>
                                <div class="step-item text-center flex-grow-1" data-tab="documents">
                                    <div class="step-circle">5</div>
                                    <div class="step-label">Documents</div>
                                </div>
                            </div>

                            {{-- Tabs --}}
                            <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active" id="personal-tab" data-bs-toggle="tab"
                                        data-bs-target="#personal" type="button">
                                        <i class="ti ti-user"></i> Personal
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="shop-tab" data-bs-toggle="tab" data-bs-target="#shop"
                                        type="button">
                                        <i class="ti ti-building-store"></i> Shop
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="tax-tab" data-bs-toggle="tab" data-bs-target="#tax"
                                        type="button">
                                        <i class="ti ti-file-invoice"></i> Tax
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="bank-tab" data-bs-toggle="tab" data-bs-target="#bank"
                                        type="button">
                                        <i class="ti ti-wallet"></i> Bank
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="documents-tab" data-bs-toggle="tab"
                                        data-bs-target="#documents" type="button">
                                        <i class="ti ti-file"></i> Documents
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content mt-4">

                                {{-- ========== PERSONAL INFO TAB ========== --}}
                                <div class="tab-pane fade show active" id="personal" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="alert alert-info mb-3">
                                                <i class="ti ti-info-circle"></i> Only Name and Email are required.
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Full Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control"
                                                    value="{{ old('name', $vendor->name) }}" data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Email <span
                                                        class="text-danger">*</span></label>
                                                <input type="email" name="email" class="form-control" readonly
                                                    value="{{ old('email', $vendor->email) }}" data-required="true">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- ========== SHOP INFO TAB ========== --}}
                                <div class="tab-pane fade" id="shop" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="shop_name" id="shop_name"
                                                    class="form-control"
                                                    value="{{ old('shop_name', $shop->shop_name) }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Slug</label>
                                                <input type="text" name="shop_slug" id="shop_slug"
                                                    class="form-control" readonly
                                                    value="{{ old('shop_slug', $shop->shop_slug) }}">
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Description</label>
                                                <textarea name="shop_description" class="form-control" rows="3">{{ old('shop_description', $shop->shop_description) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Logo <span
                                                        class="text-danger">*</span></label>
                                                <input type="file" name="shop_logo" class="form-control"
                                                    accept="image/*" onchange="previewImage(this, 'logo-preview')"
                                                    data-required="true"
                                                    data-has-existing="{{ ($shop->shop_logo && Storage::disk('public')->exists($shop->shop_logo)) ? 'true' : 'false' }}">
                                                <div id="logo-preview" class="mt-2">
                                                    @if ($shop->shop_logo)
                                                    <img src="{{ asset('storage/'.$shop->shop_logo) }}"
                                                        width="80" class="rounded border">
                                                    <input type="hidden" name="existing_shop_logo"
                                                        value="{{ $shop->shop_logo }}">
                                                    @endif
                                                </div>
                                                <small class="text-muted">Leave empty to keep existing logo</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Banner</label>
                                                <input type="file" name="shop_banner" class="form-control"
                                                    accept="image/*" onchange="previewImage(this, 'banner-preview')">
                                                <div id="banner-preview" class="mt-2">
                                                    @if ($shop->shop_banner)
                                                    <img src="{{ asset('storage/'.$shop->shop_banner) }}"
                                                        width="120" class="rounded border">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Address <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" id="shop_address" name="shop_address" class="form-control" autocomplete="off"
                                                    value="{{ old('shop_address', $shop->shop_address) }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            @include('marketplace.pages.profile.location-map')
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-3">
                                                <label class="form-label">Country <span
                                                        class="text-danger">*</span></label>
                                                <select name="country_id" id="country_id"
                                                    class="form-select" data-required="true">
                                                    <option value="">Select Country</option>
                                                    @foreach ($countries ?? [] as $country)
                                                    <option value="{{ $country->id }}"
                                                        data-phonecode="{{ $country->phonecode }}" data-iso2="{{ $country->iso2 }}"
                                                        {{ old('country_id', $shop->shop_country) == $country->id ? 'selected' : '' }}>
                                                        {{ $country->name }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-3">
                                                <label class="form-label">State <span
                                                        class="text-danger">*</span></label>
                                                <select name="state_id" id="state_id"
                                                    class="form-select" data-required="true">
                                                    <option value="">Select State</option>
                                                    @foreach ($states ?? [] as $state)
                                                    <option value="{{ $state->id }}"
                                                        {{ old('state_id', $shop->shop_state) == $state->id ? 'selected' : '' }}>
                                                        {{ $state->name }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-3">
                                                <label class="form-label">City <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="shop_city" class="form-control"
                                                    value="{{ old('shop_city', $shop->shop_city) }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-3">
                                                <label for="shop_postal_code" class="form-label">Postal Code <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" id="shop_postal_code" name="shop_postal_code" class="form-control" autocomplete="postal-code" aria-describedby="postal-check-status" maxlength="20" data-lookup-url="{{ route('vendor.location.postal-code', ['pin' => '123456']) }}"
                                                    value="{{ old('shop_postal_code', $shop->shop_postal_code) }}"
                                                    data-required="true">
                                                <div id="postal-check-status" class="panel-postal-status" role="status" aria-live="polite"></div>
                                                <button type="button" id="postal-check-retry" class="btn btn-sm btn-outline-secondary mt-2" hidden>Check again</button>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Email <span
                                                        class="text-danger">*</span></label>
                                                <input type="email" name="shop_email" class="form-control"
                                                    value="{{ old('shop_email', $shop->shop_email) }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-3">
                                                <label class="form-label">Phone Code <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="shop_phone_code" id="shop_phone_code"
                                                    class="form-control"
                                                    value="{{ old('shop_phone_code', $shop->shop_phone_code) }}"
                                                    readonly data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Phone <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="shop_phone" id="vendor-otp-phone" class="form-control"
                                                    value="{{ old('shop_phone', $shop->shop_phone) }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        @if(config('vendor_phone.enabled'))
                                        <div class="col-12 mb-3" id="vendor-phone-verification"
                                            data-send="{{ route('vendor.phone.send') }}" data-confirm="{{ route('vendor.phone.confirm') }}"
                                            data-api-key="{{ config('vendor_phone.api_key') }}" data-auth-domain="{{ config('vendor_phone.auth_domain') }}"
                                            data-project-id="{{ config('vendor_phone.project_id') }}" data-app-id="{{ config('vendor_phone.app_id') }}"
                                            data-csrf="{{ csrf_token() }}" data-verified="{{ \App\Services\VendorPhoneVerification::verified((int)$shop->id, \App\Services\VendorPhoneVerification::number(old('shop_phone_code',$shop->shop_phone_code),old('shop_phone',$shop->shop_phone))) ? '1' : '0' }}">
                                            <div class="d-flex gap-2 flex-wrap align-items-center">
                                                <button type="button" class="btn btn-outline-primary" data-otp-send>Send verification code</button>
                                                <input class="form-control vendor-otp-code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" aria-label="SMS verification code" placeholder="6-digit code" data-otp-code hidden>
                                                <button type="button" class="btn btn-primary" data-otp-confirm hidden>Verify mobile</button>
                                            </div>
                                            <div id="vendor-phone-captcha"></div>
                                            <small data-otp-status role="status" aria-live="polite"></small>
                                        </div>
                                        @endif
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Shop WhatsApp</label>
                                                <input type="text" name="shop_whatsapp" class="form-control"
                                                    value="{{ old('shop_whatsapp', $shop->shop_whatsapp) }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Shop Website</label>
                                                <input type="url" name="shop_website" class="form-control"
                                                    value="{{ old('shop_website', $shop->shop_website) }}">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Business Type <span
                                                        class="text-danger">*</span></label>
                                                <select name="business_type" id="business_type" class="form-select"
                                                    data-required="true">
                                                    <option value="">Select Business Type</option>
                                                    @foreach ($businessTypes ?? [] as $type)
                                                    <option value="{{ $type->slug }}"
                                                        {{ old('business_type', $shop->business_type) == $type->slug ? 'selected' : '' }}>
                                                        {{ $type->name }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>


                                        {{-- Categories Multi-Select --}}
                                        <div class="col-md-12">
                                            <div class="mb-3">
                                                <label class="form-label">Business Categories <span
                                                        class="text-danger">*</span></label>
                                                <select name="categories[]" id="categories_select"
                                                    class="form-control" multiple data-required="true">
                                                    @foreach ($mainCategories ?? [] as $category)
                                                    <option value="{{ $category->id }}"
                                                        {{ in_array($category->id, $selectedCategories ?? []) ? 'selected' : '' }}>
                                                        {{ $category->name }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                <small class="text-muted">Select one or more categories that best
                                                    describe your business (You can select multiple)</small>
                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <div class="form-check mb-3">
                                                <input type="checkbox" class="form-check-input" id="accepts_cod"
                                                    name="accepts_cod" value="1"
                                                    {{ old('accepts_cod', $shop->accepts_cod) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="accepts_cod">Accept Cash on
                                                    Delivery (COD)</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- ========== TAX INFO TAB ========== --}}
                                <div class="tab-pane fade" id="tax" role="tabpanel">
                                    @if($verifiedProfile)
                                        @php $change = $profileReviews->get('tax'); @endphp
                                        @if($change)
                                            <div class="alert alert-{ $change->status === 'rejected' ? 'danger' : ($change->status === 'accepted' ? 'success' : 'warning') }">
                                                Latest change request: <strong>{{ ucfirst($change->status) }}</strong>.
                                                @if($change->review_notes)<div>Admin note: {{ $change->review_notes }}</div>@endif
                                                @if($change->status === 'pending')<div>Current approved values are displayed below. A new request may be submitted after review.</div>@endif
                                            </div>
                                        @endif
                                    @endif
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="alert alert-info mb-3">
                                                <i class="ti ti-info-circle"></i> PAN Number, PAN Holder Name, and
                                                Business Registration Date are mandatory.
                                            </div>
                                        </div>
                                        <h6 class="border-bottom pb-2 mb-3">GST Information</h6>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">GST Number</label>
                                                <input type="text" name="gst_number" class="form-control" maxlength="15" autocomplete="off" spellcheck="false"
                                                    value="{{ old('gst_number', $shop->taxInfo->gst_number ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">GST Type</label>
                                                <select name="gst_type" class="form-select">
                                                    <option value="">Select</option>
                                                    <option value="regular"
                                                        {{ ($shop->taxInfo->gst_type ?? '') == 'regular' ? 'selected' : '' }}>
                                                        Regular</option>
                                                    <option value="composition"
                                                        {{ ($shop->taxInfo->gst_type ?? '') == 'composition' ? 'selected' : '' }}>
                                                        Composition</option>
                                                    <option value="casual"
                                                        {{ ($shop->taxInfo->gst_type ?? '') == 'casual' ? 'selected' : '' }}>
                                                        Casual</option>
                                                    <option value="unregistered"
                                                        {{ ($shop->taxInfo->gst_type ?? '') == 'unregistered' ? 'selected' : '' }}>
                                                        Unregistered</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">GST Registration Date</label>
                                                <input type="date" name="gst_registration_date"
                                                    class="form-control"
                                                    value="{{ old('gst_registration_date', $shop->taxInfo?->gst_registration_date ? \Carbon\Carbon::parse($shop->taxInfo->gst_registration_date)->format('Y-m-d') : '') }}">
                                            </div>
                                        </div>

                                        <h6 class="border-bottom pb-2 mb-3 mt-3">PAN Information</h6>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">PAN Number <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="pan_number" class="form-control" maxlength="10" autocomplete="off" spellcheck="false"
                                                    value="{{ old('pan_number', $shop->taxInfo->pan_number ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">PAN Holder Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="pan_holder_name" class="form-control"
                                                    value="{{ old('pan_holder_name', $shop->taxInfo->pan_holder_name ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>

                                        <div class="col-12 mb-3" id="vendor-tax-check" data-url="{{ route('vendor.tax.check') }}">
                                            <div class="small" data-tax-status role="status" aria-live="polite">Enter PAN to check its format and duplicate registration.</div>
                                            <div class="small text-muted mt-1">Government identity verification requires manual review. Format checks do not establish ownership.</div>
                                            <a href="https://eportal.incometax.gov.in/iec/foservices/#/pre-login/verifyYourPAN/" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary mt-2">Verify on Income Tax Portal</a>
                                            <a href="https://services.gst.gov.in/services/searchtp" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary mt-2">Verify GSTIN on GST Portal</a>
                                        </div>
                                        <h6 class="border-bottom pb-2 mb-3 mt-3">International Tax</h6>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">VAT Number</label>
                                                <input type="text" name="vat_number" class="form-control"
                                                    value="{{ old('vat_number', $shop->taxInfo->vat_number ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">EIN Number</label>
                                                <input type="text" name="ein_number" class="form-control"
                                                    value="{{ old('ein_number', $shop->taxInfo->ein_number ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Tax ID</label>
                                                <input type="text" name="tax_id" class="form-control"
                                                    value="{{ old('tax_id', $shop->taxInfo->tax_id ?? '') }}">
                                            </div>
                                        </div>

                                        <h6 class="border-bottom pb-2 mb-3 mt-3">Business Registration</h6>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Business Registration Number</label>
                                                <input type="text" name="business_registration_number"
                                                    class="form-control"
                                                    value="{{ old('business_registration_number', $shop->taxInfo->business_registration_number ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Business License Number</label>
                                                <input type="text" name="business_license_number"
                                                    class="form-control"
                                                    value="{{ old('business_license_number', $shop->taxInfo->business_license_number ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Business Registration Date <span
                                                        class="text-danger">*</span></label>
                                                <input type="date" name="business_registration_date"
                                                    class="form-control @error('business_registration_date') is-invalid @enderror"
                                                    value="{{ old('business_registration_date', $shop->taxInfo?->business_registration_date ? \Carbon\Carbon::parse($shop->taxInfo->business_registration_date)->format('Y-m-d') : '') }}"
                                                    data-required="true">
                                                @error('business_registration_date')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="alert alert-info mt-2">
                                        <i class="ti ti-info-circle"></i> Your tax information will be verified by our
                                        team
                                    </div>
                                </div>

                                {{-- ========== BANK INFO TAB ========== --}}
                                <div class="tab-pane fade" id="bank" role="tabpanel">
                                    @if($verifiedProfile)
                                        @php $change = $profileReviews->get('bank'); @endphp
                                        @if($change)
                                            <div class="alert alert-{ $change->status === 'rejected' ? 'danger' : ($change->status === 'accepted' ? 'success' : 'warning') }">
                                                Latest change request: <strong>{{ ucfirst($change->status) }}</strong>.
                                                @if($change->review_notes)<div>Admin note: {{ $change->review_notes }}</div>@endif
                                                @if($change->status === 'pending')<div>Current approved values are displayed below. A new request may be submitted after review.</div>@endif
                                            </div>
                                        @endif
                                    @endif
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="alert alert-info mb-3">
                                                <i class="ti ti-info-circle"></i> All fields in Bank Account Details
                                                section are mandatory.
                                            </div>
                                        </div>
                                        <h6 class="border-bottom pb-2 mb-3">Bank Account Details</h6>
                                        <div class="col-12 mb-3" id="vendor-bank-check" data-url="{{ route('vendor.bank.ifsc-check') }}">
                                            <div class="small text-muted" role="status" aria-live="polite" data-bank-status>Enter IFSC to look up the bank branch. Account ownership requires manual review.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Account Holder Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="account_holder_name" class="form-control"
                                                    value="{{ old('account_holder_name', $shop->bankInfo->account_holder_name ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Account Number <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="account_number" class="form-control" inputmode="numeric" autocomplete="off"
                                                    value="{{ old('account_number', $shop->bankInfo->account_number ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Bank Name <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="bank_name" class="form-control"
                                                    value="{{ old('bank_name', $shop->bankInfo->bank_name ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Bank Branch <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="bank_branch" class="form-control"
                                                    value="{{ old('bank_branch', $shop->bankInfo->bank_branch ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">IFSC Code <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="ifsc_code" class="form-control" maxlength="11" autocomplete="off"
                                                    value="{{ old('ifsc_code', $shop->bankInfo->ifsc_code ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">SWIFT Code</label>
                                                <input type="text" name="swift_code" class="form-control"
                                                    value="{{ old('swift_code', $shop->bankInfo->swift_code ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Routing Number</label>
                                                <input type="text" name="routing_number" class="form-control"
                                                    value="{{ old('routing_number', $shop->bankInfo->routing_number ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">IBAN Number</label>
                                                <input type="text" name="iban_number" class="form-control"
                                                    value="{{ old('iban_number', $shop->bankInfo->iban_number ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Bank Address <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="bank_address" class="form-control"
                                                    value="{{ old('bank_address', $shop->bankInfo->bank_address ?? '') }}"
                                                    data-required="true">
                                            </div>
                                        </div>

                                        <h6 class="border-bottom pb-2 mb-3 mt-3">Digital Payments</h6>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">UPI ID</label>
                                                <input type="text" name="upi_id" class="form-control"
                                                    value="{{ old('upi_id', $shop->bankInfo->upi_id ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">PayPal Email</label>
                                                <input type="email" name="paypal_email" class="form-control"
                                                    value="{{ old('paypal_email', $shop->bankInfo->paypal_email ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Stripe Account ID</label>
                                                <input type="text" name="stripe_account_id" class="form-control"
                                                    value="{{ old('stripe_account_id', $shop->bankInfo->stripe_account_id ?? '') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Razorpay Account ID</label>
                                                <input type="text" name="razorpay_account_id" class="form-control"
                                                    value="{{ old('razorpay_account_id', $shop->bankInfo->razorpay_account_id ?? '') }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="alert alert-warning mt-2">
                                        <i class="ti ti-alert-triangle"></i> All payouts will be sent to this bank
                                        account
                                    </div>
                                </div>

                                {{-- ========== DOCUMENTS TAB ========== --}}
                                <div class="tab-pane fade" id="documents" role="tabpanel">
                                    <div class="row">
                                        @if($reviewDocuments->isNotEmpty())
                                        <div class="col-12 mb-3">
                                            <h6>Document review status</h6>
                                            @foreach($reviewDocuments as $reviewDoc)
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                    <span>{{ $reviewDoc->document_name }}</span>
                                                    <span class="badge {{ $reviewDoc->verification_status === 'verified' ? 'bg-success' : ($reviewDoc->verification_status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $reviewDoc->verification_status === 'verified' ? 'Accepted' : ucfirst($reviewDoc->verification_status ?? 'pending') }}</span>
                                                    @if($reviewDoc->verification_status === 'verified')<small class="text-muted"><i class="ti ti-lock"></i> Locked</small>@endif
                                                    @if($shop->documents->contains('id', $reviewDoc->id))<a class="btn btn-sm btn-outline-primary" href="{{ route('vendor.verification-documents.download', $reviewDoc->id) }}">Download</a>@endif
                                                    @if($reviewDoc->review_notes)<small class="{{ $reviewDoc->verification_status === 'rejected' ? 'text-danger' : 'text-muted' }}">Admin note: {{ $reviewDoc->review_notes }}</small>@endif
                                                    @if($reviewDoc->verification_status === 'rejected')<small class="text-danger">Upload a corrected {{ $reviewDoc->document_name }} below.</small>@endif
                                                </div>
                                            @endforeach
                                        </div>
                                        @endif
                                        <div class="col-md-12">
                                            <div class="alert alert-danger mb-3">
                                                <i class="ti ti-alert-circle"></i> PAN Card, Cancelled Cheque, Bank
                                                Statement, Address Proof, and Identity Proof are mandatory.
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">PAN Card Copy <span
                                                        class="text-danger">*</span></label>
                                                <input type="file" name="documents[pan_card]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'pan_card' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'pan_card_preview')"
                                                    data-required="true">
                                                <div id="pan_card_preview" class="mt-2">
                                                    @php $panDoc = $shop->documents->where('document_type', 'pan_card')->first(); @endphp
                                                    @if ($panDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden" name="existing_documents[pan_card]"
                                                        value="{{ $panDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">GST Certificate</label>
                                                <input type="file" name="documents[gst_certificate]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'gst_certificate' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'gst_certificate_preview')">
                                                <div id="gst_certificate_preview" class="mt-2">
                                                    @php $gstDoc = $shop->documents->where('document_type', 'gst_certificate')->first(); @endphp
                                                    @if ($gstDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden"
                                                        name="existing_documents[gst_certificate]"
                                                        value="{{ $gstDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Cancelled Cheque / Bank Proof <span
                                                        class="text-danger">*</span></label>
                                                <input type="file" name="documents[cancelled_cheque]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'cancelled_cheque' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'cancelled_cheque_preview')"
                                                    data-required="true">
                                                <div id="cancelled_cheque_preview" class="mt-2">
                                                    @php $chequeDoc = $shop->documents->where('document_type', 'cancelled_cheque')->first(); @endphp
                                                    @if ($chequeDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden"
                                                        name="existing_documents[cancelled_cheque]"
                                                        value="{{ $chequeDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Bank Statement <span
                                                        class="text-danger">*</span></label>
                                                <input type="file" name="documents[bank_statement]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'bank_statement' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'bank_statement_preview')"
                                                    data-required="true">
                                                <div id="bank_statement_preview" class="mt-2">
                                                    @php $bankDoc = $shop->documents->where('document_type', 'bank_statement')->first(); @endphp
                                                    @if ($bankDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden"
                                                        name="existing_documents[bank_statement]"
                                                        value="{{ $bankDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Business Registration Certificate</label>
                                                <input type="file" name="documents[business_registration]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'business_registration' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'business_registration_preview')">
                                                <div id="business_registration_preview" class="mt-2">
                                                    @php $regDoc = $shop->documents->where('document_type', 'business_registration')->first(); @endphp
                                                    @if ($regDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden"
                                                        name="existing_documents[business_registration]"
                                                        value="{{ $regDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Business License</label>
                                                <input type="file" name="documents[business_license]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'business_license' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'business_license_preview')">
                                                <div id="business_license_preview" class="mt-2">
                                                    @php $licenseDoc = $shop->documents->where('document_type', 'business_license')->first(); @endphp
                                                    @if ($licenseDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden"
                                                        name="existing_documents[business_license]"
                                                        value="{{ $licenseDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Address Proof <span
                                                        class="text-danger">*</span></label>
                                                <input type="file" name="documents[address_proof]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'address_proof' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'address_proof_preview')"
                                                    data-required="true">
                                                <div id="address_proof_preview" class="mt-2">
                                                    @php $addressDoc = $shop->documents->where('document_type', 'address_proof')->first(); @endphp
                                                    @if ($addressDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden" name="existing_documents[address_proof]"
                                                        value="{{ $addressDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Identity Proof <span
                                                        class="text-danger">*</span></label>
                                                <input type="file" name="documents[identity_proof]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'identity_proof' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'identity_proof_preview')"
                                                    data-required="true">
                                                <div id="identity_proof_preview" class="mt-2">
                                                    @php $identityDoc = $shop->documents->where('document_type', 'identity_proof')->first(); @endphp
                                                    @if ($identityDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden"
                                                        name="existing_documents[identity_proof]"
                                                        value="{{ $identityDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Trade License</label>
                                                <input type="file" name="documents[trade_license]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'trade_license' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'trade_license_preview')">
                                                <div id="trade_license_preview" class="mt-2">
                                                    @php $tradeDoc = $shop->documents->where('document_type', 'trade_license')->first(); @endphp
                                                    @if ($tradeDoc)
                                                    <span class="text-muted">Stored securely</span>
                                                    <span class="badge bg-success ms-2">Uploaded</span>
                                                    <input type="hidden" name="existing_documents[trade_license]"
                                                        value="{{ $tradeDoc->id }}">
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Other Documents</label>
                                                <input type="file" name="documents[other]" @disabled($reviewDocuments->contains(fn($doc) => $doc->document_type === 'other' && $doc->verification_status === 'verified'))
                                                    class="form-control document-input" accept=".pdf,.jpg,.jpeg,.png"
                                                    onchange="previewDocument(this, 'other_preview')">
                                                <div id="other_preview" class="mt-2"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="alert alert-danger mt-2">
                                        <i class="ti ti-alert-circle"></i> Accepted documents are locked and cannot be replaced. All documents must be clear and valid. Fake
                                        documents will lead to rejection.
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between gap-2 mt-4 pt-3 border-top">
                                <button type="button" class="btn btn-secondary" id="prevBtn"
                                    style="display: none;">
                                    <i class="ti ti-arrow-left"></i> Previous
                                </button>
                                <div class="ms-auto">
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="ti ti-device-floppy"></i> Save & Continue
                                    </button>
                                </div>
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
@if(config('vendor_phone.enabled'))
<script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js" defer></script>
<script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-auth-compat.js" defer></script>
<script src="{{ asset('adminpanel/assets/js/pages/vendor-phone-otp.js') }}?v=1" defer></script>
@endif
<script src="{{ asset('adminpanel/assets/js/pages/vendor-tax-check.js') }}?v=2" defer></script>
<script src="{{ asset('adminpanel/assets/js/pages/vendor-bank-check.js') }}?v=1" defer></script>
@if(in_array(\App\Models\WebsiteSetting::current()?->map_provider,['ola','google'],true))

<script src="{{ asset('adminpanel/assets/js/pages/vendor-dual-map.js') }}?v=4-coordinate-fill" defer></script>
@endif
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
<script src="{{ asset('adminpanel/assets/js/pages/update4-marketplace-pages-profile-complete-4.js') }}?v=ed1f03200b"
        data-u4-0="{{ json_encode(($verifiedProfile), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode((route("get.states")), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode(($verifiedProfile), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode(($verifiedProfile), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
<script src="{{ asset('adminpanel/assets/js/pages/vendor-postal-check.js') }}?v=2-fallback" defer></script>
@endpush

@push('styles')
@if(config('vendor_phone.enabled'))
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/vendor-phone-otp.css') }}?v=1">
@endif
@if(in_array(\App\Models\WebsiteSetting::current()?->map_provider,['ola','google'],true))

<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/vendor-dual-map.css') }}?v=2-address-first">
@endif
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/vendor-postal-check.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-profile-complete-235206670f.css') }}?v=235206670f">
@endpush