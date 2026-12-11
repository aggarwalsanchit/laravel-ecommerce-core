{{-- resources/views/admin/pages/products/analytics.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Product Analytics')

@section('content')
    <div class="page-content">
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Product Analytics Dashboard</h4>
                    <p class="text-muted mb-0">Track your product performance</p>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">Products</a></li>
                        <li class="breadcrumb-item active">Analytics</li>
                    </ol>
                </div>
            </div>
@if(auth('admin')->user()?->can('view_reports'))
<div class="card mb-3"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2"><span>View the expanded product engagement metrics, cart quantities and order activity.</span><a class="btn btn-primary btn-sm" href="{{ route('admin.engagement',['dimension'=>'product']) }}">Detailed engagement</a></div></div>
@endif


            @include('management.partials.co-purchase-analytics')

            {{-- Date Range Filter --}}
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.products.analytics') }}" class="row align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control"
                                value="{{ request('start_date', $startDate ?? now()->subDays(30)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control"
                                value="{{ request('end_date', $endDate ?? now()->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Period</label>
                            <select name="period" class="form-select" onchange="this.form.submit()">
                                <option value="7" {{ request('period', 30) == 7 ? 'selected' : '' }}>Last 7 days
                                </option>
                                <option value="30" {{ request('period', 30) == 30 ? 'selected' : '' }}>Last 30 days
                                </option>
                                <option value="90" {{ request('period', 30) == 90 ? 'selected' : '' }}>Last 90 days
                                </option>
                                <option value="365" {{ request('period', 30) == 365 ? 'selected' : '' }}>Last 12 months
                                </option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="ti ti-filter me-1"></i> Apply Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Statistics Overview Row 1 --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Products</h6>
                                    <h2 class="mb-0">{{ $totalProducts ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-package panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Active Products</h6>
                                    <h2 class="mb-0">{{ $activeProducts ?? 0 }}</h2>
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
                                <i class="ti ti-currency-dollar panel-u4-icon-40"></i>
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
                                    <h6 class="mb-0">Total Orders</h6>
                                    <h2 class="mb-0">{{ number_format($totalOrders ?? 0) }}</h2>
                                </div>
                                <i class="ti ti-shopping-cart panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Pending Approval</h6>
                                    <h2 class="mb-0">{{ $pendingApproval ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-clock panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-purple text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Low Stock</h6>
                                    <h2 class="mb-0">{{ $lowStockCount ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-alert-triangle panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-pink text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Avg Order Value</h6>
                                    <h2 class="mb-0">${{ number_format($avgOrderValue ?? 0, 2) }}</h2>
                                </div>
                                <i class="ti ti-receipt panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- Top Products by Revenue --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-chart-line me-1"></i> Top Products by Revenue
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="table-light bg-dark-subtle">
                                        <tr>
                                            <th>#</th>
                                            <th>Product</th>
                                            <th>Revenue</th>
                                            <th>Orders</th>
                                            <th>Views</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topRevenueProducts ?? [] as $index => $product)
                                            <tr>
                                                <td>{{ $index + 1 }}
                            
                        
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @php $mainImage = $product->images->where('is_main', true)->first(); @endphp
                                @if ($mainImage)
                                    <img src="{{ asset('storage/products/' . $mainImage->image) }}"
                                        alt="{{ $product->name }}" style="width: 30px; height: 30px; object-fit: cover;"
                                        class="rounded">
                                @else
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                        style="width: 30px; height: 30px;">
                                        <i class="ti ti-package text-primary"></i>
                                    </div>
                                @endif
                                <div>
                                    <a href="{{ route('admin.products.show', $product->id) }}"
                                        class="text-decoration-none fw-semibold">
                                        {{ $product->name }}
                                    </a>
                                    <br>
                                    <small class="text-muted">SKU: {{ $product->sku ?? 'N/A' }}</small>
                                </div>
                            </div>
                    
                
                </td>
                <td class="text-success fw-bold">
                    ${{ number_format($product->total_revenue ?? 0, 2) }}
            
        
        </td>
        <td>
            <span class="badge bg-warning">{{ number_format($product->total_orders ?? 0) }}</span>
    
    
    </td>
    <td>
        <span class="badge bg-info">{{ number_format($product->total_views ?? 0) }}</span>
        
        
    </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="text-center py-4 table-empty">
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

    {{-- Top Products by Views --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="ti ti-eye me-1"></i> Top Products by Views
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover text-nowrap mb-0">
                        <thead class="table-light bg-dark-subtle">
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th>Total Views</th>
                                <th>Avg Daily</th>
                                <th>Orders</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topViewsProducts ?? [] as $index => $product)
                                <tr>
                                    <td>{{ $index + 1 }}
                
            
            </td>
            <td>
                <div class="d-flex align-items-center gap-2">
                    @php $mainImage = $product->images->where('is_main', true)->first(); @endphp
                    @if ($mainImage)
                        <img src="{{ asset('storage/products/' . $mainImage->image) }}" alt="{{ $product->name }}"
                            style="width: 30px; height: 30px; object-fit: cover;" class="rounded">
                    @else
                        <div class="bg-light rounded d-flex align-items-center justify-content-center"
                            style="width: 30px; height: 30px;">
                            <i class="ti ti-package text-primary"></i>
                        </div>
                    @endif
                    <div>
                        <a href="{{ route('admin.products.show', $product->id) }}"
                            class="text-decoration-none fw-semibold">
                            {{ $product->name }}
                        </a>
                        <br>
                        <small class="text-muted">SKU: {{ $product->sku ?? 'N/A' }}</small>
                    </div>
                </div>
        
    
    </td>
    <td>
        <span class="fw-bold text-primary">{{ number_format($product->total_views ?? 0) }}</span>
        
        
    </td>
    <td>
        <span class="badge bg-info">{{ number_format(($product->total_views ?? 0) / 30, 1) }}</span>
        
        
    </td>
    <td>
        <span class="badge bg-warning">{{ number_format($product->total_orders ?? 0) }}</span>
        
        
    </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="text-center py-4 table-empty">
            <i class="ti ti-eye-off panel-u4-icon-48"></i>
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
    </div>

    <div class="row mt-4">
        {{-- Top Products by Orders --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-shopping-cart me-1"></i> Top Products by Orders
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap mb-0">
                            <thead class="table-light bg-dark-subtle">
                                <tr>
                                    <th>#</th>
                                    <th>Product</th>
                                    <th>Orders</th>
                                    <th>Revenue</th>
                                    <th>Conversion</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topOrdersProducts ?? [] as $index => $product)
                                    @php
                                        $conversionRate =
                                            $product->total_views > 0
                                                ? ($product->total_orders / $product->total_views) * 100
                                                : 0;
                                    @endphp
                                    <tr>
                                        <td>{{ $index + 1 }}
                    
                
                </td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        @php $mainImage = $product->images->where('is_main', true)->first(); @endphp
                        @if ($mainImage)
                            <img src="{{ asset('storage/products/' . $mainImage->image) }}" alt="{{ $product->name }}"
                                style="width: 30px; height: 30px; object-fit: cover;" class="rounded">
                        @else
                            <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                style="width: 30px; height: 30px;">
                                <i class="ti ti-package text-primary"></i>
                            </div>
                        @endif
                        <div>
                            <a href="{{ route('admin.products.show', $product->id) }}"
                                class="text-decoration-none fw-semibold">
                                {{ $product->name }}
                            </a>
                            <br>
                            <small class="text-muted">SKU: {{ $product->sku ?? 'N/A' }}</small>
                        </div>
                    </div>
            
        
        </td>
        <td>
            <span class="fw-bold text-warning">{{ number_format($product->total_orders ?? 0) }}</span>
    
    
    </td>
    <td class="text-success">
        ${{ number_format($product->total_revenue ?? 0, 2) }}
        
        
    </td>
    <td>
        <span class="badge bg-info">{{ number_format($conversionRate, 1) }}%</span>
        
        
    </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="text-center py-4 table-empty">
            <i class="ti ti-shopping-cart-off panel-u4-icon-48"></i>
            <p class="mt-2">No order data available</p>
            
            
        </td>
    </tr>
    @endforelse
    </tbody>
    </table>
    </div>
    </div>
    </div>
    </div>

    {{-- Low Stock Products --}}
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="ti ti-alert-triangle me-1"></i> Low Stock Products
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover text-nowrap mb-0">
                        <thead class="table-light bg-dark-subtle">
                            <tr>
                                <th>Product</th>
                                <th>Current Stock</th>
                                <th>Threshold</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockProducts ?? [] as $product)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            @php $mainImage = $product->images->where('is_main', true)->first(); @endphp
                                            @if ($mainImage)
                                                <img src="{{ asset('storage/products/' . $mainImage->image) }}"
                                                    alt="{{ $product->name }}"
                                                    style="width: 30px; height: 30px; object-fit: cover;" class="rounded">
                                            @else
                                                <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                    style="width: 30px; height: 30px;">
                                                    <i class="ti ti-package text-primary"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <a href="{{ route('admin.products.show', $product->id) }}"
                                                    class="text-decoration-none fw-semibold">
                                                    {{ $product->name }}
                                                </a>
                                                <br>
                                                <small class="text-muted">SKU: {{ $product->sku ?? 'N/A' }}</small>
                                            </div>
                                        </div>
                
            
            </td>
            <td class="fw-bold text-danger">
                {{ number_format($product->stock_quantity) }}
        
    
    </td>
    <td>
        <span class="badge bg-warning">{{ number_format($product->low_stock_threshold) }}</span>
        
        
    </td>
    <td>
        <span class="badge bg-warning text-dark">
            <i class="ti ti-alert-triangle"></i> Low Stock
        </span>
        
        
    </td>
    <td>
        <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-sm btn-primary">
            <i class="ti ti-edit"></i> Update Stock
        </a>
        
        
    </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="text-center py-4 table-empty">
            <i class="ti ti-package panel-u4-icon-48"></i>
            <p class="mt-2">No low stock products</p>
            
            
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
        {{-- Performance Chart --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-chart-line me-1"></i> Performance Overview (Last 30 Days)
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="performanceChart" height="300"></canvas>
                </div>
            </div>
        </div>

        {{-- Product Performance Summary --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-chart-pie me-1"></i> Product Performance Summary
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center p-3">
                        <div class="row mb-3">
                            <div class="col-6">
                                <div class="bg-light rounded p-2">
                                    <h4 class="text-primary mb-0">{{ $totalProducts ?? 0 }}</h4>
                                    <small class="text-muted">Total Products</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="bg-light rounded p-2">
                                    <h4 class="text-success mb-0">{{ $activeProducts ?? 0 }}</h4>
                                    <small class="text-muted">Active</small>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <div class="bg-light rounded p-2">
                                    <h4 class="text-info mb-0">{{ number_format($avgViewsPerProduct ?? 0, 0) }}</h4>
                                    <small class="text-muted">Avg Views/Product</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="bg-light rounded p-2">
                                    <h4 class="text-warning mb-0">${{ number_format($avgRevenuePerProduct ?? 0, 2) }}</h4>
                                    <small class="text-muted">Avg Revenue/Product</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="bg-light rounded p-2">
                                    <h4 class="text-danger mb-0">{{ number_format($avgOrdersPerProduct ?? 0, 0) }}</h4>
                                    <small class="text-muted">Avg Orders/Product</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="bg-light rounded p-2">
                                    <h4 class="text-purple mb-0">{{ number_format($conversionRate ?? 0, 1) }}%</h4>
                                    <small class="text-muted">Conversion Rate</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="text-center">
                        <small class="text-muted">
                            <i class="ti ti-info-circle"></i> Data based on selected date range
                        </small>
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
                        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                            <i class="ti ti-plus me-1"></i> Add New Product
                        </a>
                        <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                            <i class="ti ti-list me-1"></i> Manage Products
                        </a>
                        @if (($lowStockCount ?? 0) > 0)
                            <a data-panel-loader="off" href="{{ route('admin.products.export-low-stock') }}" class="btn btn-warning">
                                <i class="ti ti-download me-1"></i> Export Low Stock Report
                            </a>
                        @endif
                        <button type="button" class="btn btn-info" onclick="refreshAnalytics()">
                            <i class="ti ti-refresh me-1"></i> Refresh Data
                        </button>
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
    <script src="{{ asset('adminpanel/assets/js/pages/update4-admin-pages-products-analytics-3.js') }}?v=f826478b23"
        data-u4-0="{{ json_encode((isset($chartLabels) && isset($chartViewsData) && count($chartLabels) > 0), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode(((isset($chartLabels) && isset($chartViewsData) && count($chartLabels) > 0) ? ($chartLabels ?? []) : null), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode(((isset($chartLabels) && isset($chartViewsData) && count($chartLabels) > 0) ? ($chartViewsData ?? []) : null), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode(((isset($chartLabels) && isset($chartViewsData) && count($chartLabels) > 0) ? ($chartOrdersData ?? []) : null), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-4="{{ json_encode(((isset($chartLabels) && isset($chartViewsData) && count($chartLabels) > 0) ? ($chartRevenueData ?? []) : null), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-products-analytics-fce5246ed4.css') }}?v=fce5246ed4">
@endpush
