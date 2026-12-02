{{-- resources/views/admin/pages/vendors/show.blade.php --}}

@extends('management.layouts.app')

@section('title', 'Shop Details - ' . $shop->shop_name)

@section('content')
@php
$admin = auth('admin')->user();

$profileCompletion = max(
0,
min(100, (float) ($shop->profile_completed ?? 0))
);

$isPending = $shop->account_status === 'pending';
$isVerified = $shop->account_status === 'verified';
$isRejected = $shop->account_status === 'rejected';
$isSuspended = $shop->account_status === 'suspended';

$completion = \App\Http\Controllers\Vendor\VendorApprovedController::calculateCompletion($shop);
$profileIsComplete = $completion['is_ready'];
$documentsVerified = $completion['documents_verified'];
$isReadyForApproval = $isPending && $profileIsComplete && $documentsVerified;

$canApprove = $admin->can('approve_vendors') &&
$isReadyForApproval;

$canReject = $admin->can('approve_vendors') &&
$isPending;

$canSuspend = $admin->can('suspend_vendors') &&
$isVerified;

$canReactivate = $admin->can('suspend_vendors') &&
$isSuspended;
@endphp
<div class="page-content">
    <div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Shop Details', 'description' => 'Review shop profile, verification and staff.'])


        {{-- Shop Banner --}}
        <div class="card mb-4">
            <div class="position-relative">
                @if ($shop->shop_banner && Storage::disk('public')->exists($shop->shop_banner))
                <img src="{{ asset('storage/'.$shop->shop_banner) }}" alt="{{ $shop->shop_name }}" class="img-fluid w-100"
                    style="height: 200px; object-fit: cover; border-radius: 10px 10px 0 0;">
                @else
                <div class="bg-primary w-100 d-flex align-items-center justify-content-center"
                    style="height: 200px; border-radius: 10px 10px 0 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h1 class="text-white">{{ $shop->shop_name }}</h1>
                </div>
                @endif

                {{-- Shop Logo Overlay --}}
                <div class="position-absolute bottom-0 start-0 translate-middle-y ms-4">
                    <div class="border border-4 border-white rounded-circle bg-white shadow-sm"
                        style="width: 100px; height: 100px;">
                        @if ($shop->shop_logo && Storage::disk('public')->exists($shop->shop_logo))
                        <img src="{{ asset('storage/'.$shop->shop_logo) }}" alt="{{ $shop->shop_name }}"
                            class="rounded-circle w-100 h-100" style="object-fit: cover;">
                        @else
                        <div
                            class="bg-primary rounded-circle w-100 h-100 d-flex align-items-center justify-content-center text-white fs-1 fw-bold">
                            {{ strtoupper(substr($shop->shop_name, 0, 1)) }}
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Shop Header Info --}}
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h2 class="mb-2">{{ $shop->shop_name }}</h2>
                        <p class="text-muted mb-2">
                            <i class="ti ti-mail me-1"></i> {{ $shop->shop_email }} &nbsp;&nbsp;
                            <i class="ti ti-phone me-1"></i> +{{ $shop->shop_phone_code ?? '+91' }}
                            {{ $shop->shop_phone }}
                        </p>
                        <p class="text-muted mb-2">
                            <i class="ti ti-map-pin me-1"></i> {{ $shop->shop_address }}, {{ $shop->shop_city }},
                            {{ $shop->shop_state }}
                            @if ($shop->shop_postal_code)
                            - {{ $shop->shop_postal_code }}
                            @endif
                        </p>
                        <p class="text-muted">
                            <i class="ti ti-world me-1"></i>
                            @if ($shop->shop_state)
                            {{ $shop->state?->name ?? $shop->shop_state ?? 'N/A' }},
                            @else
                            {{ $shop->shop_state ?? 'N/A' }},
                            @endif
                            @if ($shop->shop_country)
                            {{ $shop->country?->name ?? $shop->shop_country ?? 'N/A' }}
                            @else
                            {{ $shop->shop_country ?? 'N/A' }}
                            @endif
                        </p>
                        @if ($shop->shop_website)
                        <p><i class="ti ti-world me-1"></i> <a href="{{ $shop->shop_website }}"
                                target="_blank">{{ $shop->shop_website }}</a></p>
                        @endif
                    </div>
                    <div class="col-md-4 text-md-end">

                        {{-- Action Buttons --}}
                        <div class="btn-group-vertical w-100">

                            {{-- Pending Shop --}}
                            @if ($isPending && $admin->can('approve_vendors'))

                            <div class="btn-group mb-2">

                                @if ($canApprove)

                                <button type="button"
    class="btn btn-success"
    onclick="showApproveModal()">
    <i class="ti ti-check"></i> Approve Shop
</button>

                                @else

                                <button type="button"
                                    class="btn btn-success"
                                    disabled>

                                    <i class="ti ti-lock me-1"></i>
                                    Approve

                                </button>

                                @endif

                                @if ($canReject)

                                <button type="button"
                                    class="btn btn-danger"
                                    onclick="showRejectModal({{ $shop->id }}, {{ \Illuminate\Support\Js::from($shop->shop_name) }})">

                                    <i class="ti ti-x me-1"></i>
                                    Reject

                                </button>

                                @endif

                            </div>

                            @if (!$isReadyForApproval)

                            <div class="alert alert-warning text-start py-2 mb-2">
                                <small>
                                    <i class="ti ti-info-circle me-1"></i>

                                    All mandatory profile fields must be completed and every uploaded document must be accepted before approval.
                                </small>
                            </div>

                            @endif

                            @endif


                            {{-- Verified Shop --}}
                            @if ($canSuspend)

                            <button type="button"
                                class="btn btn-warning mb-2"
                                onclick="showSuspendModal({{ $shop->id }}, {{ \Illuminate\Support\Js::from($shop->shop_name) }})">

                                <i class="ti ti-ban me-1"></i>
                                Suspend Shop

                            </button>

                            @endif


                            {{-- Suspended Shop --}}
                            @if ($canReactivate)

                            <button type="button"
                                class="btn btn-success mb-2"
                                onclick="reactivateShop()">

                                <i class="ti ti-check me-1"></i>
                                Reactivate Shop

                            </button>

                            @endif


                            {{-- Rejected Shop --}}
                            @if ($isRejected)

                            <div class="alert alert-danger text-start py-2 mb-2">
                                <small>
                                    <i class="ti ti-alert-circle me-1"></i>

                                    Waiting for the shop owner to correct
                                    and resubmit the application.
                                </small>
                            </div>

                            @endif


                            {{-- View Staff --}}
                            @if ($admin->can('view_vendors'))

                            <a href="{{ route('admin.vendors.staff', $shop->id) }}"
                                class="btn btn-info mt-2">

                                <i class="ti ti-users me-1"></i>
                                View Staff Members

                            </a>

                            @endif


                            {{-- Back to Vendors --}}
                            <a href="{{ route('admin.vendors.index') }}"
                                class="btn btn-secondary mt-2">

                                <i class="ti ti-arrow-left me-1"></i>
                                Back to Vendors

                            </a>

                        </div>

                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Left Column --}}
            <div class="col-md-4">
                {{-- Shop Information --}}
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0"><i class="ti ti-building-store"></i> Shop Information</h5>
                        @if ($admin->hasRole('super_admin'))
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                            data-bs-target="#vendorTypeModal">
                            <i class="ti ti-edit"></i> Change Type
                        </button>
                        @endif
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th width="45%">Shop Slug:</th>
                                <td>{{ $shop->shop_slug ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Vendor Type:</th>
                                <td>
                                    <span class="badge bg-secondary"
                                        id="vendorTypeBadge">{{ ucfirst(str_replace('_', ' ', $shop->vendor_type ?? 'N/A')) }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>Product Approval:</th>
                                <td>
                                    <span class="badge {{ $shop->products_require_approval ? 'bg-warning text-dark' : 'bg-success' }} text-wrap text-start">
                                        {{ $shop->products_require_approval ? 'Admin approval required' : 'Pre-approved' }}
                                    </span>
                                    @if($admin->can('approve_vendors') && $admin->can('view_vendors'))
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary text-wrap" data-bs-toggle="modal" data-bs-target="#productApprovalPolicyModal">
                                            <i class="ti ti-edit"></i> Change Policy
                                        </button>
                                    </div>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Business Type:</th>
                                <td>{{ ucfirst(str_replace('_', ' ', $shop->business_type ?? 'N/A')) }}</td>
                            </tr>
                            <tr>
                                <th>WhatsApp:</th>
                                <td>{{ $shop->shop_whatsapp ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>COD Accepted:</th>
                                <td>
                                    @if ($shop->accepts_cod)
                                    <span class="badge bg-success">Yes</span>
                                    @else
                                    <span class="badge bg-danger">No</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Commission Rate:</th>
                                <td>{{ $shop->commission_rate ?? 10 }}%</td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Location Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-map-pin"></i> Location Information</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th width="45%">Country:</th>
                                <td>
                                    @if ($shop->country)
                                    <span class="fw-semibold">{{ $shop->country?->name ?? $shop->shop_country ?? 'N/A' }}</span>
                                    <small class="text-muted d-block">Code: {{ $shop->country->code }} | Phone:
                                        {{ $shop->country->phonecode }}</small>
                                    @else
                                    {{ $shop->shop_country ?? 'N/A' }}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>State:</th>
                                <td>
                                    @if ($shop->state)
                                    {{ $shop->state?->name ?? $shop->shop_state ?? 'N/A' }}
                                    @else
                                    {{ $shop->shop_state ?? 'N/A' }}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>City:</th>
                                <td>{{ $shop->shop_city ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Postal Code:</th>
                                <td>{{ $shop->shop_postal_code ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Phone Code:</th>
                                <td>{{ $shop->shop_phone_code ?? '+91' }}</td>
                            </tr>
                            <tr>
                                <th>Full Address:</th>
                                <td>{{ $shop->shop_address ?? 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Owner Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-user"></i> Owner Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            @if ($shop->owner && $shop->owner->avatar)
                            <img src="{{ Storage::url($shop->owner->avatar) }}" alt="{{ $shop->owner->name }}"
                                class="rounded-circle" style="width: 80px; height: 80px; object-fit: cover;">
                            @else
                            <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center text-white"
                                style="width: 80px; height: 80px; font-size: 32px;">
                                {{ substr($shop->owner->name ?? 'O', 0, 1) }}
                            </div>
                            @endif
                        </div>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <th width="40%">Name:</th>
                                <td>{{ $shop->owner->name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td>{{ $shop->owner->email ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Phone:</th>
                                <td>{{ $shop->owner->phone ?? 'N/A' }}
                                    (<strong>{{ $shop->owner->phone_code ?? '+91' }}</strong>)</td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    @if ($shop->owner && $shop->owner->is_active)
                                    <span class="badge bg-success">Active</span>
                                    @else
                                    <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Verification Status --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-shield"></i> Verification Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            @if ($shop->account_status === 'verified')
                            <span class="badge bg-success fs-14 p-2">✓ Verified</span>
                            @elseif($shop->account_status === 'pending')
                            <span class="badge bg-warning fs-14 p-2">⏳ Pending Verification</span>
                            @elseif($shop->account_status === 'suspended')
                            <span class="badge bg-warning fs-14 p-2">✗ Suspended</span>
                            @else
                            <span class="badge bg-danger fs-14 p-2">✗ Rejected</span>
                            @endif
                        </div>
                        @if ($shop->verified_at)
                        <p class="text-muted mb-0"><small>Verified on:
                                {{ $shop->verified_at->format('d M Y, h:i A') }}</small></p>
                        @endif
                        @if ($shop->verification_notes)
                        <p class="text-muted mt-2"><small>Notes: {{ $shop->verification_notes }}</small></p>
                        @endif
                    </div>
                </div>

                {{-- Profile Completion --}}
                <div class="card mb-4">

                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="ti ti-chart-line me-1"></i>
                            Profile Completion
                        </h5>
                    </div>

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center mb-2">

                            <span class="text-muted">
                                Completion Progress
                            </span>

                            <span class="fw-bold fs-16">
                                {{ $profileCompletion }}%
                            </span>

                        </div>


                        {{-- Progress Bar --}}
                        <div class="position-relative mb-2">

                            <div class="progress" style="height: 12px;">

                                <div class="progress-bar
                    {{ $profileCompletion >= 70 ? 'bg-success' : 'bg-warning' }}"

                                    role="progressbar"
                                    style="width: {{ $profileCompletion }}%"
                                    aria-valuenow="{{ $profileCompletion }}"
                                    aria-valuemin="0"
                                    aria-valuemax="100">

                                </div>

                            </div>

                            {{-- Mandatory Completion Marker --}}
                            <div class="position-absolute top-0"
                                style="left: 70%; height: 12px; border-left: 2px solid #343a40;">
                            </div>

                        </div>


                        <div class="d-flex justify-content-between mb-3">

                            <small class="text-muted">0%</small>

                            <small class="text-muted">
                                70% Required
                            </small>

                            <small class="text-muted">100%</small>

                        </div>


                        {{-- Mandatory and Optional Information --}}
                        <div class="border rounded p-3 mb-3">

                            <div class="d-flex justify-content-between align-items-center mb-2">

                                <span>
                                    Mandatory Information
                                </span>

                                <span class="badge
                    {{ $profileIsComplete || $isVerified
                        ? 'bg-success-subtle text-success'
                        : 'bg-secondary-subtle text-secondary' }}">

                                    {{ $profileIsComplete || $isVerified ? 'Complete' : 'Not confirmed' }}

                                </span>

                            </div>

                            <div class="d-flex justify-content-between align-items-center">

                                <span>
                                    Optional Information
                                </span>

                                <span class="badge bg-info-subtle text-info">

                                    {{ $profileIsComplete || $isVerified ? max(0, $profileCompletion - 70) . '/30' : 'Not available' }}

                                </span>

                            </div>

                        </div>


                        {{-- Approval Status --}}
                        @if ($isVerified)

                        <div class="alert alert-success mb-0">

                            <i class="ti ti-circle-check me-1"></i>

                            <strong>Verified Shop</strong>

                            <p class="small mb-0 mt-1">
                                This shop has been approved.
                                The owner can complete optional
                                information later.
                            </p>

                        </div>

                        @elseif ($isSuspended)

                        <div class="alert alert-warning mb-0">

                            <i class="ti ti-ban me-1"></i>

                            <strong>Shop Suspended</strong>

                            <p class="small mb-0 mt-1">
                                Marketplace access is currently restricted.
                            </p>

                        </div>

                        @elseif ($isRejected)

                        <div class="alert alert-danger mb-0">

                            <i class="ti ti-alert-circle me-1"></i>

                            <strong>Application Rejected</strong>

                            <p class="small mb-0 mt-1">
                                Waiting for the owner to correct
                                and resubmit the application.
                            </p>

                        </div>

                        @elseif ($isReadyForApproval)

                        <div class="alert alert-success mb-0">

                            <i class="ti ti-circle-check me-1"></i>

                            <strong>Ready for Approval</strong>

                            <p class="small mb-0 mt-1">
                                All mandatory information is complete.
                                Optional information is not required
                                for approval.
                            </p>

                        </div>

                        @else

                        <div class="alert alert-warning mb-0">

                            <i class="ti ti-clock me-1"></i>

                            <strong>{{ $profileIsComplete ? 'Document Review Required' : 'Profile Incomplete' }}</strong>

                            <p class="small mb-0 mt-1">
                                {{ $profileIsComplete ? 'Accept every uploaded document before approving this shop.' : 'The shop owner must complete all mandatory information before approval.' }}
                            </p>

                        </div>

                        @endif

                    </div>

                </div>
            </div>

            {{-- Right Column --}}
            <div class="col-md-8">
                {{-- Shop Description --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-file-description"></i> Shop Description</h5>
                    </div>
                    <div class="card-body">
                        <p>{{ $shop->shop_description ?? 'No description provided.' }}</p>
                    </div>
                </div>

                {{-- Tax Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-file-invoice"></i> Tax Information</h5>
                    </div>
                    <div class="card-body">
                        @if ($shop->taxInfo)
                        <div class="row">
                            <div class="col-md-6">
                                <h6>GST Information</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <th width="45%">GST Number:</th>
                                        <td>{{ $shop->taxInfo->gst_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>GST Type:</th>
                                        <td>{{ ucfirst($shop->taxInfo->gst_type ?? 'N/A') }}</td>
                                    </tr>
                                    <tr>
                                        <th>GST Reg. Date:</th>
                                        <td>{{ $shop->taxInfo->gst_registration_date ? \Carbon\Carbon::parse($shop->taxInfo->gst_registration_date)->format('d M Y') : 'N/A' }}
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>PAN Information</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <th width="45%">PAN Number:</th>
                                        <td>{{ $shop->taxInfo->pan_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>PAN Holder:</th>
                                        <td>{{ $shop->taxInfo->pan_holder_name ?? 'N/A' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>International Tax</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <th width="45%">VAT Number:</th>
                                        <td>{{ $shop->taxInfo->vat_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>EIN Number:</th>
                                        <td>{{ $shop->taxInfo->ein_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Tax ID:</th>
                                        <td>{{ $shop->taxInfo->tax_id ?? 'N/A' }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>Business Registration</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <th width="45%">Reg. Number:</th>
                                        <td>{{ $shop->taxInfo->business_registration_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>License Number:</th>
                                        <td>{{ $shop->taxInfo->business_license_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Reg. Date:</th>
                                        <td>{{ $shop->taxInfo->business_registration_date ? \Carbon\Carbon::parse($shop->taxInfo->business_registration_date)->format('d M Y') : 'N/A' }}
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        @else
                        <p class="text-muted">No tax information provided.</p>
                        @endif
                    </div>
                </div>

                {{-- Bank Information --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-wallet"></i> Bank Information</h5>
                    </div>
                    <div class="card-body">
                        @if ($shop->bankInfo)
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Account Details</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <th width="45%">Account Holder:</th>
                                        <td>{{ $shop->bankInfo->account_holder_name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Account Number:</th>
                                        <td>{{ $shop->bankInfo->account_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Bank Name:</th>
                                        <td>{{ $shop->bankInfo->bank_name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Bank Branch:</th>
                                        <td>{{ $shop->bankInfo->bank_branch ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>IFSC Code:</th>
                                        <td>{{ $shop->bankInfo->ifsc_code ?? 'N/A' }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>Additional Details</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <th width="45%">SWIFT Code:</th>
                                        <td>{{ $shop->bankInfo->swift_code ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>IBAN Number:</th>
                                        <td>{{ $shop->bankInfo->iban_number ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>UPI ID:</th>
                                        <td>{{ $shop->bankInfo->upi_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th>PayPal Email:</th>
                                        <td>{{ $shop->bankInfo->paypal_email ?? 'N/A' }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        @else
                        <p class="text-muted">No bank information provided.</p>
                        @endif
                    </div>
                </div>

                @if($admin->can('approve_vendors') && $admin->can('view_vendors'))
                @php $profileChanges = \App\Models\Vendor\ShopProfileChange::where('shop_id', $shop->id)->latest('id')->get(); @endphp
                <div class="card mb-4">
                    <div class="card-header"><h5 class="card-title mb-0">Business Profile Change Requests</h5></div>
                    <div class="card-body">
                    @forelse($profileChanges as $change)
                        <div class="border rounded p-3 mb-3">
                            <h6>{{ ucfirst($change->section) }} details #{{ $change->id }} — {{ ucfirst($change->status) }}</h6>
                            <small class="text-muted">{{ $change->created_at }}</small>
                            <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Field</th><th>Previous value</th><th>Requested value</th></tr></thead><tbody>
                            @foreach($change->proposed_values as $field => $value)
                                @if(($change->previous_values[$field] ?? null) !== $value)
                                <tr><td>{{ \Illuminate\Support\Str::headline($field) }}</td><td>{{ $change->previous_values[$field] ?? '—' }}</td><td>{{ $value ?? '—' }}</td></tr>
                                @endif
                            @endforeach
                            </tbody></table></div>
                            @if($change->review_notes)<p>Admin note: {{ $change->review_notes }}</p>@endif
                            @if($change->status === 'pending')
                                <form method="POST" action="{{ route('admin.vendors.profile-changes.review', [$shop->id, $change->id]) }}">
                                    @csrf
                                    <label class="form-label">Review note (required)</label>
                                    <textarea name="review_notes" class="form-control mb-2" required maxlength="2000"></textarea>
                                    <p class="text-muted small">Verify the new details independently before accepting. Accepted documents are not replaced by this action.</p>
                                    <button name="decision" value="accepted" class="btn btn-success" type="submit">Accept Changes</button>
                                    <button name="decision" value="rejected" class="btn btn-outline-danger" type="submit">Reject Changes</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">No business profile change requests.</p>
                    @endforelse
                    </div>
                </div>
                @endif
                {{-- Documents --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-file"></i> Uploaded Documents</h5>
                        <span class="text-muted small">{{ $shop->documents->where('verification_status', 'verified')->count() }} / {{ $shop->documents->count() }} accepted</span>
                    </div>
                    <div class="card-body">
                        @foreach($errors->all() as $error)
                            <div class="alert alert-danger">{{ $error }}</div>
                        @endforeach
                        @if ($shop->documents && $shop->documents->count() > 0)
                        @if($admin->can('approve_vendors') && $shop->documents->contains(fn($doc) => $doc->verification_status !== 'verified'))
                            <form method="POST" action="{{ route('admin.vendors.documents.accept-all', $shop->id) }}" class="border rounded p-3 mb-3">
                                @csrf
                                <input type="hidden" name="document_revision" value="{{ hash('sha256', $shop->documents->sortBy('id')->map(fn($doc) => $doc->id . '|' . $doc->document_path . '|' . $doc->verification_status . '|' . $doc->reviewed_at)->implode('\n')) }}">
                                <label class="form-label" for="bulk-review-notes">Note for all pending or rejected documents</label>
                                <textarea id="bulk-review-notes" name="review_notes" class="form-control mb-2" maxlength="2000" required></textarea>
                                <button type="submit" class="btn btn-success">Accept All Documents</button>
                                <small class="text-muted d-block mt-1">Only accept after reviewing all uploaded files. Existing acceptance notes are preserved.</small>
                            </form>
                        @endif
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Document Type</th>
                                        <th>Document Name</th>
                                        <th>Status / Review Note</th>
                                        <th>Uploaded On</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($shop->documents as $document)
                                    <tr>
                                        <td>
                                            <span
                                                class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $document->document_type)) }}</span>
                                        </td>
                                        <td>{{ $document->document_name }}</td>
                                        <td>
                                            @if ($document->verification_status === 'verified')
                                            <span class="badge bg-success">Accepted</span>
                                            @elseif(($document->verification_status ?? 'pending') === 'pending')
                                            <span class="badge bg-warning">Pending</span>
                                            @else
                                            <span class="badge bg-danger">Rejected</span>
                                            @endif
                                            @if($document->review_notes)<div class="small text-wrap mt-1" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $document->review_notes }}</div>@endif
                                        </td>
                                        <td>{{ $document->created_at->format('d M Y') }}</td>
                                        <td>
                                            @if ($admin->can('approve_vendors') && \Illuminate\Support\Facades\Route::has('admin.verification-documents.download'))
                                            <a data-panel-loader="off" href="{{ route('admin.verification-documents.download', $document->id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="ti ti-download"></i> Download
                                            </a>
                                            @foreach(['verified' => 'Accept', 'rejected' => 'Reject'] as $reviewStatus => $reviewLabel)
                                                @if($document->verification_status !== $reviewStatus && ($reviewStatus !== 'rejected' || !$shop->verified_at || $document->verification_status !== 'verified'))
                                                <details class="mt-2">
                                                    <summary class="btn btn-sm {{ $reviewStatus === 'verified' ? 'btn-outline-success' : 'btn-outline-danger' }}">{{ $reviewLabel }}</summary>
                                                    <form class="mt-2" method="POST" action="{{ route('admin.vendors.documents.review', ['id'=>$shop->id,'document'=>$document->id]) }}">
                                                        @csrf
                                                        <input type="hidden" name="verification_status" value="{{ $reviewStatus }}">
                                                        <input type="hidden" name="document_revision" value="{{ hash('sha256', $document->document_path . '|' . $document->verification_status . '|' . $document->reviewed_at) }}">
                                                        <label class="form-label" for="review-{{ $document->id }}-{{ $reviewStatus }}">{{ $reviewLabel }} note *</label>
                                                        <textarea id="review-{{ $document->id }}-{{ $reviewStatus }}" name="review_notes" class="form-control form-control-sm mb-2" maxlength="2000" required></textarea>
                                                        <button type="submit" class="btn btn-sm {{ $reviewStatus === 'verified' ? 'btn-success' : 'btn-danger' }}">Confirm {{ $reviewLabel }}</button>
                                                    </form>
                                                </details>
                                                @endif
                                            @endforeach
                                            @if($document->reviewed_at)<small class="text-muted">Reviewed {{ $document->reviewed_at->format('d M Y H:i') }}</small>@endif
                                            @else
                                            <span class="text-muted small">Private document</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @else
                        <p class="text-muted">No documents uploaded.</p>
                        @endif
                    </div>
                </div>

                {{-- Categories --}}
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="ti ti-category"></i> Business Categories</h5>
                    </div>
                    <div class="card-body">
                        @if ($shop->categories && $shop->categories->count() > 0)
                        @foreach ($shop->categories as $category)
                        <span class="badge bg-primary fs-12 p-2 me-1 mb-1">{{ $category->name }}</span>
                        @endforeach
                        @else
                        <p class="text-muted">No categories selected.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Change Vendor Type Modal --}}
@if (auth('admin')->user()->hasRole('super_admin'))

<div class="modal fade" id="vendorTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Change Vendor Type</h5>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">

                <input type="hidden"
                    id="vendorTypeShopId"
                    value="{{ $shop->id }}">

                <div class="mb-3">
                    <label class="form-label">
                        Current Vendor Type
                    </label>

                    <input type="text"
                        class="form-control"
                        value="{{ $shop->store_type_label }}"
                        readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        New Vendor Type
                    </label>

                    <select id="newVendorType"
                        class="form-select">

                        <option value="third_party"
                            @selected($shop->isThirdParty())>
                            Third Party Store
                        </option>

                        <option value="own_store"
                            @selected($shop->isOwnStore())>
                            Own Store
                        </option>

                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        Commission Rate (%)
                    </label>

                    <input type="number"
                        id="newCommissionRate"
                        class="form-control"
                        min="0"
                        max="100"
                        step="1"
                        value="{{ $shop->getEffectiveCommissionRate() }}">
                </div>

                <div class="alert alert-info d-none"
                    id="ownStoreNotice">

                    <i class="ti ti-info-circle me-1"></i>

                    Own Store products are exempt from
                    marketplace commission and seller payouts.

                </div>

            </div>

            <div class="modal-footer">

                <button type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="button"
                    class="btn btn-primary"
                    onclick="changeVendorType()">
                    Update Vendor Type
                </button>

            </div>

        </div>
    </div>
</div>

@endif

{{-- Change Product Approval Policy Modal --}}
@if($admin->can('approve_vendors') && $admin->can('view_vendors'))
<div class="modal fade" id="productApprovalPolicyModal" tabindex="-1" aria-labelledby="productApprovalPolicyTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.vendors.product-approval-policy', $shop->id) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="productApprovalPolicyTitle">Change Product Approval Policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="currentProductApprovalPolicy">Current Product Approval Policy</label>
                        <input type="text" class="form-control" id="currentProductApprovalPolicy" value="{{ $shop->products_require_approval ? 'Admin approval required' : 'Pre-approved' }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="newProductApprovalPolicy">New Product Approval Policy</label>
                        <select class="form-select" id="newProductApprovalPolicy" name="products_require_approval" required>
                            <option value="0" @selected(!$shop->products_require_approval)>Pre-approved</option>
                            <option value="1" @selected($shop->products_require_approval)>Admin approval required</option>
                        </select>
                    </div>
                    <div class="alert alert-info mb-0">
                        <div class="mb-2"><strong>Pre-approved:</strong> Active products can appear on the storefront immediately after saving.</div>
                        <div class="mb-2"><strong>Admin approval required:</strong> Products remain hidden until an administrator accepts them.</div>
                        <small>Applies to future product submissions and edits. Existing product decisions are unchanged.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Approval Policy</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Approve Modal with Verification Notes --}}
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Verify & Approve Shop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="approveShopId">
                <div class="mb-3">
                    <label class="form-label">Shop Name</label>
                    <input type="text" id="approveShopName" class="form-control" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Product approval policy</label><select class="form-select" name="products_require_approval" id="approveProductPolicy"><option value="0" @selected(!$shop->products_require_approval)>Pre-approved</option><option value="1" @selected($shop->products_require_approval)>Admin approval required</option></select></div><div class="mb-3"><label class="form-label">Verification Notes <span class="text-danger">*</span></label>
                    <textarea id="verificationNotes" class="form-control" rows="4"
                        placeholder="Enter verification notes (e.g., documents verified, business details confirmed, etc.)"></textarea>
                    <small class="text-muted">These notes will be saved and visible to the vendor</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="confirmApprove()">Approve Shop</button>
            </div>
        </div>
    </div>
</div>

{{-- Reject Modal with Verification Notes --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Shop Application</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="rejectShopId">
                <div class="mb-3">
                    <label class="form-label">Shop Name</label>
                    <input type="text" id="rejectShopName" class="form-control" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea id="rejectionReason" class="form-control" rows="4"
                        placeholder="Enter reason for rejection (e.g., incomplete documents, invalid information, etc.)"></textarea>
                    <small class="text-muted">This reason will be shared with the vendor</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="confirmReject()">Reject Shop</button>
            </div>
        </div>
    </div>
</div>

{{-- Suspend Modal with Suspension Reason --}}
<div class="modal fade" id="suspendModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Suspend Shop</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="suspendShopId">
                <div class="mb-3">
                    <label class="form-label">Shop Name</label>
                    <input type="text" id="suspendShopName" class="form-control" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Suspension Reason <span class="text-danger">*</span></label>
                    <textarea id="suspensionReason" class="form-control" rows="4"
                        placeholder="Enter reason for suspension (e.g., policy violation, fraudulent activity, etc.)"></textarea>
                    <small class="text-muted">This reason will be shared with the vendor</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="confirmSuspend()">Suspend Shop</button>
            </div>
        </div>
    </div>
</div>

{{-- Message Modal --}}
<div class="modal fade" id="messageModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Message to Vendor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="messageShopId">
                <div class="mb-3">
                    <label class="form-label">Message Type</label>
                    <select id="messageType" class="form-select">
                        <option value="general">General</option>
                        <option value="approval">Approval</option>
                        <option value="suspension">Suspension</option>
                        <option value="verification">Verification</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Message</label>
                    <textarea id="messageText" class="form-control" rows="4" placeholder="Enter your message..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="sendMessage()">Send Message</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Change Vendor Type
    let thirdPartyRate = {{ (int) ($shop->isThirdParty() ? $shop->commission_rate : 10) }};

    function updateCommissionField() {
        const isOwnStore = $('#newVendorType').val() === 'own_store';

        if (isOwnStore) {
            $('#newCommissionRate')
                .val(0)
                .prop('disabled', true);

            $('#ownStoreNotice').removeClass('d-none');
        } else {
            $('#newCommissionRate')
                .val(thirdPartyRate)
                .prop('disabled', false);

            $('#ownStoreNotice').addClass('d-none');
        }
    }

    $(document).ready(function() {

        updateCommissionField();

        $('#newCommissionRate').on('input', function() {
            if ($('#newVendorType').val() === 'third_party') {
                thirdPartyRate = $(this).val();
            }
        });

        $('#newVendorType').on('change', function() {
            updateCommissionField();
        });
    });

    function changeVendorType() {

        const newType = $('#newVendorType').val();

        const commissionRate = newType === 'own_store' ?
            0 :
            $('#newCommissionRate').val();

        Swal.fire({
            title: 'Change Store Type?',
            text: 'Are you sure you want to update this store?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#0d6efd',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, update it!'
        }).then((result) => {

            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: @json(route('admin.vendors.change-type', $shop->id)),
                type: 'POST',
            headers: { 'Accept': 'application/json' },

                data: {
                    _token: @json(csrf_token()),
                    vendor_type: newType,
                    commission_rate: commissionRate
                },

                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        text: response.message
                    }).then(() => {
                        window.location.reload();
                    });
                },

                error: function(xhr) {

                    const errors = xhr.responseJSON?.errors;

                    const message = errors ?
                        Object.values(errors).flat().join(' ') :
                        xhr.responseJSON?.message ||
                        'Something went wrong.';

                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: message
                    });
                }
            });
        });
    }

    // Show Approve Modal
    function showApproveModal(shopId = @json($shop->id), shopName = {{ \Illuminate\Support\Js::from($shop->shop_name) }}) {
        $('#approveShopId').val(shopId);
        $('#approveShopName').val(shopName);
        $('#verificationNotes').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('approveModal')).show();
    }

    // Confirm Approve
    function confirmApprove() {
        let shopId = $('#approveShopId').val();
        let notes = $('#verificationNotes').val();

        if (!notes) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Notes',
                text: 'Please enter verification notes.'
            });
            return;
        }

        Swal.fire({
            title: 'Processing...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.ajax({
            url: @json(route('admin.vendors.approve', $shop->id)),
            type: 'POST',
            headers: { 'Accept': 'application/json' },
            data: {
                _token: '{{ csrf_token() }}',
                verification_notes: notes,
                products_require_approval: $('#approveProductPolicy').val()
            },
            success: function(response) {
                if (response.success) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('approveModal')).hide();
                    Swal.fire({
                        icon: 'success',
                        title: 'Approved!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join(' ') : (xhr.responseJSON?.message || 'Something went wrong.')
                });
            }
        });
    }

    // Show Reject Modal
    function showRejectModal(shopId, shopName) {
        $('#rejectShopId').val(shopId);
        $('#rejectShopName').val(shopName);
        $('#rejectionReason').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('rejectModal')).show();
    }

    // Confirm Reject
    function confirmReject() {
        let shopId = $('#rejectShopId').val();
        let reason = $('#rejectionReason').val();

        if (!reason) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Reason',
                text: 'Please enter rejection reason.'
            });
            return;
        }

        Swal.fire({
            title: 'Processing...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.ajax({
            url: @json(route('admin.vendors.reject', $shop->id)),
            type: 'POST',
            headers: { 'Accept': 'application/json' },
            data: {
                _token: '{{ csrf_token() }}',
                verification_notes: reason
            },
            success: function(response) {
                if (response.success) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('rejectModal')).hide();
                    Swal.fire({
                        icon: 'success',
                        title: 'Rejected!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join(' ') : (xhr.responseJSON?.message || 'Something went wrong.')
                });
            }
        });
    }

    // Show Suspend Modal
    function showSuspendModal(shopId, shopName) {
        $('#suspendShopId').val(shopId);
        $('#suspendShopName').val(shopName);
        $('#suspensionReason').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('suspendModal')).show();
    }

    // Confirm Suspend
    function confirmSuspend() {
        let shopId = $('#suspendShopId').val();
        let reason = $('#suspensionReason').val();

        if (!reason) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Reason',
                text: 'Please provide a reason for suspension.'
            });
            return;
        }

        Swal.fire({
            title: 'Processing...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.ajax({
            url: @json(route('admin.vendors.suspend', $shop->id)),
            type: 'POST',
            headers: { 'Accept': 'application/json' },
            data: {
                _token: '{{ csrf_token() }}',
                reason: reason
            },
            success: function(response) {
                if (response.success) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('suspendModal')).hide();
                    Swal.fire({
                        icon: 'success',
                        title: 'Suspended!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join(' ') : (xhr.responseJSON?.message || 'Something went wrong.')
                });
            }
        });
    }

    // Send Message
    function sendMessage() {
        let shopId = $('#messageShopId').val();
        let type = $('#messageType').val();
        let message = $('#messageText').val();

        if (!message) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Message',
                text: 'Please enter a message.'
            });
            return;
        }

        Swal.fire({
            title: 'Sending...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        $.ajax({
            url: @json(url('admin/vendors/' . $shop->id . '/send-message')),
            type: 'POST',
            headers: { 'Accept': 'application/json' },
            data: {
                _token: '{{ csrf_token() }}',
                type: type,
                message: message
            },
            success: function(response) {
                if (response.success) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('messageModal')).hide();
                    $('#messageText').val('');
                    Swal.fire({
                        icon: 'success',
                        title: 'Sent!',
                        text: response.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: response.message
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join(' ') : (xhr.responseJSON?.message || 'Something went wrong.')
                });
            }
        });
    }

    function showMessageModal(shopId, shopName) {
        $('#messageShopId').val(shopId);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('messageModal')).show();
    }

    function reactivateShop() {

        Swal.fire({
            title: 'Reactivate Shop?',
            text: 'The shop owner and active staff members will regain marketplace access.',
            icon: 'warning',

            showCancelButton: true,

            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',

            confirmButtonText: 'Yes, Reactivate',
            cancelButtonText: 'Cancel'

        }).then(function(result) {

            if (!result.isConfirmed) {
                return;
            }

            Swal.fire({
                title: 'Processing...',
                text: 'Please wait',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({

                url: @json(route('admin.vendors.reactivate', $shop->id)),

                type: 'POST',
            headers: { 'Accept': 'application/json' },

                data: {
                    _token: @json(csrf_token())
                },

                success: function(response) {

                    if (response.success) {

                        Swal.fire({
                            icon: 'success',
                            title: 'Reactivated!',
                            text: response.message,
                            confirmButtonColor: '#198754'

                        }).then(function() {

                            window.location.reload();

                        });

                    } else {

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message ||
                                'Unable to reactivate shop.'
                        });

                    }
                },

                error: function(xhr) {

                    let message = xhr.responseJSON?.message ||
                        'Something went wrong. Please try again.';

                    if (xhr.responseJSON?.errors) {

                        message = Object.values(
                            xhr.responseJSON.errors
                        ).flat().join('\n');

                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Reactivation Failed',
                        text: message
                    });

                }
            });
        });
    }
</script>
@endpush

@push('styles')
<style>
    .bg-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .card-header {
        background-color: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    .table-sm td,
    .table-sm th {
        padding: 0.5rem;
    }

    .fs-14 {
        font-size: 14px;
    }

    .position-relative {
        position: relative;
    }

    .translate-middle-y {
        transform: translateY(-50%);
    }

    .ms-4 {
        margin-left: 1.5rem;
    }

    .border-white {
        border-color: #fff !important;
    }

    .shadow-sm {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
</style>
@endpush