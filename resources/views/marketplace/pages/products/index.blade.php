{{-- resources/views/marketplace/pages/products/index.blade.php --}}
@extends('management.layouts.app')

@section('title', 'My Products')

@section('content')

    <div class="page-content" data-update2-product-list="{{ route('vendor.products.index') }}">
        <div class="page-container">
@if(auth('vendor')->user()?->can('edit_products'))<a class="btn btn-outline-primary mb-2" href="{{ route('vendor.wholesale-contacts.index') }}">Wholesale contacts</a>@endif
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">My Products</h4>
                    <p class="text-muted mb-0">Manage your product listings</p>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('vendor.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Products</li>
                    </ol>
                </div>
            </div>

            {{-- Statistics Cards --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Products</h6>
                                    <h2 class="mb-0" data-product-stat="total">{{ $statistics['total'] ?? 0 }}</h2>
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
                                    <h2 class="mb-0" data-product-stat="active">{{ $statistics['active'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-check panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Pending Approval</h6>
                                    <h2 class="mb-0" data-product-stat="pending_approval">{{ $statistics['pending_approval'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-clock panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Low Stock</h6>
                                    <h2 class="mb-0" data-product-stat="low_stock">{{ $statistics['low_stock'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-alert-triangle panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Second Row - Additional Stats --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Approved</h6>
                                    <h2 class="mb-0" data-product-stat="approved">{{ $statistics['approved'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-check panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Rejected</h6>
                                    <h2 class="mb-0" data-product-stat="rejected">{{ $statistics['rejected'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-circle-x panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Out of Stock</h6>
                                    <h2 class="mb-0" data-product-stat="out_of_stock">{{ $statistics['out_of_stock'] ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-package-off panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h3 class="card-title mb-0">Product Management</h3>
                            <div class="d-flex gap-2">
                                <a href="{{ route('vendor.products.analytics') }}" class="btn btn-info">
                                    <i class="ti ti-chart-bar me-1"></i> Analytics
                                </a>
                                <a href="{{ route('vendor.products.create') }}" class="btn btn-primary">
                                    <i class="ti ti-plus me-1"></i> Add New Product
                                </a>

                            </div>
                        </div>
                        <div class="card-body">

                            {{-- Search and Filter --}}
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="searchInput"
                                            placeholder="Search by name or SKU..." value="{{ request('search') }}">
                                        <button class="btn btn-primary" type="button" id="searchBtn">
                                            <i class="ti ti-search"></i>
                                        </button>
                                        <button class="btn btn-secondary" type="button" id="clearSearch"
                                            style="display: none;">
                                            <i class="ti ti-x"></i> Clear
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="d-flex gap-2 justify-content-end flex-wrap">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-filter me-1"></i> Filter by Status
                                            </button>
                                            <ul class="dropdown-menu" id="statusFilter">
                                                <li><a class="dropdown-item" href="#" data-status="">All</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-status="active">Active</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-status="inactive">Inactive</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-circle-check me-1"></i> Approval Status
                                            </button>
                                            <ul class="dropdown-menu" id="approvalFilter">
                                                <li><a class="dropdown-item" href="#" data-approval="">All</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-approval="pending">Pending</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-approval="approved">Approved</a></li>
                                                <li><a class="dropdown-item" href="#"
                                                        data-approval="rejected">Rejected</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-package me-1"></i> Stock Status
                                            </button>
                                            <ul class="dropdown-menu" id="stockFilter">
                                                <li><a class="dropdown-item" href="#" data-stock="">All</a></li>
                                                <li><a class="dropdown-item" href="#" data-stock="instock">In
                                                        Stock</a></li>
                                                <li><a class="dropdown-item" href="#" data-stock="low">Low
                                                        Stock</a></li>
                                                <li><a class="dropdown-item" href="#" data-stock="out">Out of
                                                        Stock</a></li>
                                            </ul>
                                        </div>

                                        <div class="btn-group">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle"
                                                data-bs-toggle="dropdown">
                                                <i class="ti ti-arrows-sort me-1"></i> Sort By
                                            </button>
                                            <ul class="dropdown-menu" id="sortFilter">
                                                <li><a class="dropdown-item" href="#" data-sort="created_at"
                                                        data-order="desc">Newest First</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="created_at"
                                                        data-order="asc">Oldest First</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="name"
                                                        data-order="asc">Name (A-Z)</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="price"
                                                        data-order="asc">Price (Low to High)</a></li>
                                                <li><a class="dropdown-item" href="#" data-sort="price"
                                                        data-order="desc">Price (High to Low)</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3 align-items-center" data-product-bulk="{{ route('vendor.products.bulk-action') }}">
 <span class="text-muted small" data-product-selected>0 selected</span>
 @if(auth('vendor')->user()->can('edit_products'))
 <button type="button" class="btn btn-sm btn-outline-success" data-product-bulk-action="activate" disabled>Activate</button>
 <button type="button" class="btn btn-sm btn-outline-warning" data-product-bulk-action="deactivate" disabled>Deactivate</button>
 @endif
 @if(auth('vendor')->user()->can('delete_products'))
 <button type="button" class="btn btn-sm btn-outline-danger" data-product-bulk-action="delete" disabled>Delete</button>
 @endif
</div>
{{-- Products Table Container --}}
                            <div id="productsTableContainer">
                                @include('marketplace.pages.products.partials.products-table', [
                                    'products' => $products,
                                ])
                            </div>

                            {{-- Pagination Container --}}
                            <div id="paginationContainer" class="mt-3">
                                {{ $products->appends(request()->query())->links('pagination::bootstrap-5') }}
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
@endsection

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('adminpanel/assets/js/pages/update2-vendor-products-list.js') }}?v=56d6537db66b" defer></script>
    <script src="{{ asset('adminpanel/assets/js/pages/update2-product-bulk.js') }}?v=1" defer></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/marketplace-pages-products-index-ebcaba80c3.css') }}?v=ebcaba80c3">
@endpush
