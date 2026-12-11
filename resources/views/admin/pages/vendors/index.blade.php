{{-- resources/views/admin/pages/vendors/index.blade.php --}}

@extends('management.layouts.app')

@section('title', ($websiteSettings->website_name ?? 'Boron') . ' - Vendors')

@section('content')
    <div class="page-content">
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Vendors</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a
                                href="{{ route('admin.dashboard') }}">{{ $websiteSettings->website_name ?? 'Boron' }}</a>
                        </li>
                        <li class="breadcrumb-item active">Vendors</li>
                    </ol>
                </div>
            </div>

            {{-- Statistics Cards --}}
            <div class="row">
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Total Shops</h5>
                                    <h3 class="mb-0 fw-bold">{{ $stats['total'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-primary-subtle rounded-circle p-2">
                                    <i class="ti ti-building-store fs-24 text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Pending</h5>
                                    <h3 class="mb-0 fw-bold text-success">{{ $stats['pending'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-success-subtle rounded-circle p-2">
                                    <i class="ti ti-circle-check fs-24 text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Verified</h5>
                                    <h3 class="mb-0 fw-bold text-danger">{{ $stats['verified'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-danger-subtle rounded-circle p-2">
                                    <i class="ti ti-circle-x fs-24 text-danger"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="text-muted fs-13 text-uppercase">Rejected</h5>
                                    <h3 class="mb-0 fw-bold text-info">{{ $stats['rejected'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-info-subtle rounded-circle p-2">
                                    <i class="ti ti-check fs-24 text-info"></i>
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
                                    <h5 class="text-muted fs-13 text-uppercase">Suspended</h5>
                                    <h3 class="mb-0 fw-bold text-info">{{ $stats['suspended'] ?? 0 }}</h3>
                                </div>
                                <div class="avatar-sm bg-info-subtle rounded-circle p-2">
                                    <i class="ti ti-check fs-24 text-info"></i>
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
                            <h3 class="card-title">Vendor Management</h3>
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter --}}
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <form action="{{ route('admin.vendors.index') }}" method="GET" class="d-flex gap-2"
                                        id="searchForm">
                                        <input type="text" name="search" class="form-control" id="searchInput"
                                            placeholder="Search by shop name, owner, email..."
                                            value="{{ request('search') }}">
                                        <button type="submit" class="btn btn-primary" id="searchBtn">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        @if (request('search'))
                                            <a href="{{ route('admin.vendors.index') }}" class="btn btn-secondary"
                                                id="clearSearch">Clear</a>
                                        @endif
                                    </form>
                                </div>
                                <div class="col-md-8 text-end">
                                    <div class="btn-group me-2">
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                            data-bs-toggle="dropdown">
                                            Verification
                                        </button>
                                        <ul class="dropdown-menu" id="verificationFilter">
                                            <li><a class="dropdown-item {{ !request('verification') ? 'active' : '' }}"
                                                    href="#" data-verification="">All</a></li>
                                            <li><a class="dropdown-item {{ request('verification') == 'verified' ? 'active' : '' }}"
                                                    href="#" data-verification="verified">Verified</a></li>
                                            <li><a class="dropdown-item {{ request('verification') == 'pending' ? 'active' : '' }}"
                                                    href="#" data-verification="pending">Pending</a></li>
                                            <li><a class="dropdown-item {{ request('verification') == 'rejected' ? 'active' : '' }}"
                                                    href="#" data-verification="rejected">Rejected</a></li>
                                            <li><a class="dropdown-item {{ request('verification') == 'suspended' ? 'active' : '' }}"
                                                    href="#" data-verification="rejected">Suspended</a></li>
                                        </ul>
                                    </div>

                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                            data-bs-toggle="dropdown">
                                            Ready For Approve
                                        </button>
                                        <ul class="dropdown-menu" id="readyForApproveFilter">
                                            <li><a class="dropdown-item {{ !request('ready_for_approve') ? 'active' : '' }}"
                                                    href="#" data-ready-for-approve="">All</a></li>
                                            <li><a class="dropdown-item {{ request('ready_for_approve') == 'yes' ? 'active' : '' }}"
                                                    href="#" data-ready-for-approve="yes">Yes (Ready)</a></li>
                                            <li><a class="dropdown-item {{ request('ready_for_approve') == 'no' ? 'active' : '' }}"
                                                    href="#" data-ready-for-approve="no">No (Not Ready)</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            {{-- Shops Table --}}
                            <div id="vendorsTableContainer">
                                @include('admin.pages.vendors.partials.vendors-table', ['shops' => $shops])
                            </div>

                            {{-- Pagination --}}
                            <div class="mt-3" id="paginationContainer">
                                <div class="d-flex justify-content-end">
                                    {{ $shops->appends(request()->query())->links('pagination::bootstrap-5') }}
                                </div>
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
    <script src="{{ asset('adminpanel/assets/js/pages/update4-admin-pages-vendors-index-3.js') }}?v=459f59a554"
        data-u4-0="{{ json_encode((request('search')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode((request('status')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode((request('verification')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode((request('vendor_type')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-4="{{ json_encode((request('ready_for_approve')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-5="{{ json_encode(((int) request('page', 1)), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-6="{{ json_encode((route('admin.vendors.index')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-7="{{ json_encode((url('admin/vendors')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-8="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-9="{{ json_encode((url('admin/vendors')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-vendors-index-2cab657667.css') }}?v=2cab657667">
@endpush
