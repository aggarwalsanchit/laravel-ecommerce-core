{{-- resources/views/admin/pages/categories/analytics.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Category Analytics')

@section('content')
    <div class="page-content">
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Category Analytics Dashboard</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.categories.index') }}">Categories</a></li>
                        <li class="breadcrumb-item active">Analytics</li>
                    </ol>
                </div>
            </div>
@if(auth('admin')->user()?->can('view_reports'))
<div class="card mb-3"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2"><span>View the expanded category engagement metrics, cart quantities and order activity.</span><a class="btn btn-primary btn-sm" href="{{ route('admin.engagement',['dimension'=>'category']) }}">Detailed engagement</a></div></div>
@endif


            {{-- Statistics Overview --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Categories</h6>
                                    <h2 class="mb-0">{{ $totalCategories ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-folder panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Active Categories</h6>
                                    <h2 class="mb-0">{{ $activeCategories ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-check panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Views</h6>
                                    <h2 class="mb-0">{{ number_format($totalViews ?? 0) }}</h2>
                                </div>
                                <i class="ti ti-eye panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Revenue</h6>
                                    <h2 class="mb-0">${{ number_format($totalRevenue ?? 0, 2) }}</h2>
                                </div>
                                <i class="ti ti-chart-line panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Second Row of Stats --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Products</h6>
                                    <h2 class="mb-0">{{ number_format($totalProducts ?? 0) }}</h2>
                                </div>
                                <i class="ti ti-package panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Inactive Categories</h6>
                                    <h2 class="mb-0">{{ $inactiveCategories ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-x panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-purple text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Featured</h6>
                                    <h2 class="mb-0">{{ $featuredCategories ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-star panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-pink text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Popular</h6>
                                    <h2 class="mb-0">{{ $popularCategories ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-flame panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Approval Status Row --}}
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Approved Categories</h6>
                                    <h2 class="mb-0">{{ $approvedCount ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-check panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Pending Approval</h6>
                                    <h2 class="mb-0">{{ $pendingCount ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-clock panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Rejected Categories</h6>
                                    <h2 class="mb-0">{{ $rejectedCount ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-x panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- Top Categories by Views --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-eye me-1"></i> Top Categories by Views
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>#</th>
                                            <th>Category</th>
                                            <th>Total Views</th>
                                            <th>Avg Daily</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topViewsCategories ?? [] as $index => $category)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <a href="{{ route('admin.categories.show', $category->id) }}"
                                                        class="text-decoration-none fw-semibold">
                                                        {{ $category->name }}
                                                    </a>
                                                    @if ($category->parent)
                                                        <br><small class="text-muted">Parent:
                                                            {{ $category->parent->name ?? 'N/A' }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span
                                                        class="fw-bold text-primary">{{ number_format($category->total_views ?? 0) }}</span>
                                                </td>
                                                <td>
                                                    <span
                                                        class="badge bg-info">{{ number_format(($category->total_views ?? 0) / 30, 1) }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 table-empty">
                                                    <i class="ti ti-chart-bar panel-u4-icon-48"></i>
                                                    <p class="mt-2">No view data available</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Top Categories by Revenue --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-chart-line me-1"></i> Top Categories by Revenue
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>#</th>
                                            <th>Category</th>
                                            <th>Revenue</th>
                                            <th>Orders</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topRevenueCategories ?? [] as $index => $category)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <a href="{{ route('admin.categories.show', $category->id) }}"
                                                        class="text-decoration-none fw-semibold">
                                                        {{ $category->name }}
                                                    </a>
                                                </td>
                                                <td class="text-success fw-bold">
                                                    ${{ number_format($category->total_revenue ?? 0, 2) }}
                                                </td>
                                                <td>
                                                    <span
                                                        class="badge bg-warning">{{ number_format($category->total_orders ?? 0) }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 table-empty">
                                                    <i class="ti ti-chart-line panel-u4-icon-48"></i>
                                                    <p class="mt-2">No revenue data available</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                {{-- Categories with Most Products --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-package me-1"></i> Categories with Most Products
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>#</th>
                                            <th>Category</th>
                                            <th>Avg Products</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topProductCategories ?? [] as $index => $category)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <a href="{{ route('admin.categories.show', $category->id) }}"
                                                        class="text-decoration-none fw-semibold">
                                                        {{ $category->name }}
                                                    </a>
                                                </td>
                                                <td>
                                                    <span
                                                        class="fw-bold text-info">{{ number_format($category->avg_products ?? 0) }}</span>
                                                </td>
                                                <td>
                                                    @if ($category->status ?? true)
                                                        <span class="badge bg-success">Active</span>
                                                    @else
                                                        <span class="badge bg-danger">Inactive</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 table-empty">
                                                    <i class="ti ti-package-off panel-u4-icon-48"></i>
                                                    <p class="mt-2">No product data available</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pending Approval Categories --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-clock me-1"></i> Pending Approval Categories
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>Category Name</th>
                                            <th>Requested By</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($pendingCategories ?? [] as $category)
                                            <tr>
                                                <td>
                                                    <strong>{{ $category->name }}</strong>
                                                    @if ($category->parent)
                                                        <br><small class="text-muted">Parent:
                                                            {{ $category->parent->name ?? 'N/A' }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($category->requested_by)
                                                        Vendor #{{ $category->requested_by }}
                                                    @else
                                                        <span class="text-muted">System</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <small>{{ $category->created_at->format('M d, Y') }}</small>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-success"
                                                            onclick="approveCategory({{ $category->id }})"
                                                            title="Approve">
                                                            <i class="ti ti-check"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-danger"
                                                            onclick="showRejectModal({{ $category->id }}, '{{ $category->name }}')"
                                                            title="Reject">
                                                            <i class="ti ti-x"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 table-empty">
                                                    <i class="ti ti-circle-check panel-u4-icon-48"></i>
                                                    <p class="mt-2">No pending categories</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                {{-- Rejected Categories --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-circle-x me-1"></i> Rejected Categories
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>Category Name</th>
                                            <th>Rejection Reason</th>
                                            <th>Rejected Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($rejectedCategories ?? [] as $category)
                                            <tr>
                                                <td>
                                                    <strong>{{ $category->name }}</strong>
                                                    @if ($category->parent)
                                                        <br><small class="text-muted">Parent:
                                                            {{ $category->parent->name ?? 'N/A' }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-danger">
                                                    <small>{{ Str::limit($category->rejection_reason, 50) }}</small>
                                                </td>
                                                <td>
                                                    <small>{{ $category->updated_at->format('M d, Y') }}</small>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center py-4 table-empty">
                                                    <i class="ti ti-check panel-u4-icon-48"></i>
                                                    <p class="mt-2">No rejected categories</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Category Growth Chart --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-chart-bar me-1"></i> Category Growth (Last 30 Days)
                            </h5>
                        </div>
                        <div class="card-body">
                            <canvas id="categoryGrowthChart" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                {{-- Category Performance Summary --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-chart-pie me-1"></i> Category Hierarchy Summary
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <h3 class="text-primary mb-0">{{ $parentCategories ?? 0 }}</h3>
                                        <p class="text-muted mb-0">Parent Categories</p>
                                        <small class="text-muted">Level 0</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <h3 class="text-success mb-0">{{ $childCategories ?? 0 }}</h3>
                                        <p class="text-muted mb-0">Child Categories</p>
                                        <small class="text-muted">Level 1+</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <h3 class="text-info mb-0">{{ number_format($avgProductsPerCategory ?? 0, 1) }}
                                        </h3>
                                        <p class="text-muted mb-0">Avg Products/Category</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center p-3 bg-light rounded">
                                        <h3 class="text-warning mb-0">{{ number_format($avgViewsPerCategory ?? 0, 0) }}
                                        </h3>
                                        <p class="text-muted mb-0">Avg Views/Category</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                {{-- Quick Actions --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-settings me-1"></i> Quick Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex gap-3 flex-wrap">
                                <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
                                    <i class="ti ti-plus me-1"></i> Add New Category
                                </a>
                                <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">
                                    <i class="ti ti-list me-1"></i> Manage Categories
                                </a>
                                @if (($pendingCount ?? 0) > 0)
                                    <button type="button" class="btn btn-warning" onclick="approveAllPending()">
                                        <i class="ti ti-checks me-1"></i> Approve All Pending
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('adminpanel/assets/js/pages/update4-admin-pages-categories-analytics-3.js') }}?v=69c87b8159"
        data-u4-0="{{ json_encode((isset($growthLabels) && isset($growthData) && count($growthLabels) > 0), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode(((isset($growthLabels) && isset($growthData) && count($growthLabels) > 0) ? ($growthLabels ?? []) : null), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode(((isset($growthLabels) && isset($growthData) && count($growthLabels) > 0) ? ($growthData ?? []) : null), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode((url('admin/categories')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-4="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-5="{{ json_encode((url('admin/categories')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-6="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-7="{{ json_encode((route('admin.categories.bulk-action')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-8="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-9="{{ json_encode(($pendingCategories->pluck('id')->toArray() ?? []), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-categories-analytics-79e3444ff8.css') }}?v=79e3444ff8">
@endpush
