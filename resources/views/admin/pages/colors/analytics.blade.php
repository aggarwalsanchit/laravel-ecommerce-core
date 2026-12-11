{{-- resources/views/admin/pages/colors/analytics.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Color Analytics')

@section('content')
    <div class="page-content">
        <div class="page-container">

            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Color Analytics Dashboard</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.colors.index') }}">Colors</a></li>
                        <li class="breadcrumb-item active">Analytics</li>
                    </ol>
                </div>
            </div>
@if(auth('admin')->user()?->can('view_reports'))
<div class="card mb-3"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2"><span>View the expanded color engagement metrics, cart quantities and order activity.</span><a class="btn btn-primary btn-sm" href="{{ route('admin.engagement',['dimension'=>'color']) }}">Detailed engagement</a></div></div>
@endif


            {{-- Statistics Cards --}}
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Total Colors</h6>
                                    <h2 class="mb-0">{{ $totalColors ?? 0 }}</h2>
                                </div>
                                <i class="ti ti-palette panel-u4-icon-40"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">Active Colors</h6>
                                    <h2 class="mb-0">{{ $activeColors ?? 0 }}</h2>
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

            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Featured Colors</h6>
                                <h2 class="mb-0">{{ $featuredColors ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Popular Colors</h6>
                                <h2 class="mb-0">{{ $popularColors ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <div class="text-center">
                                <h6 class="mb-0">Pending Approval</h6>
                                <h2 class="mb-0">{{ $pendingCount ?? 0 }}</h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- Top Colors by Views --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-eye me-1"></i> Top Colors by Views
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>#</th>
                                            <th>Color</th>
                                            <th>Hex</th>
                                            <th>Views</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topViewsColors ?? [] as $index => $color)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div
                                                            style="width: 25px; height: 25px; background-color: {{ $color->code }}; border-radius: 50%; border: 1px solid #ddd;">
                                                        </div>
                                                        <span>{{ $color->name }}</span>
                                                    </div>
                                                </td>
                                                <td><code>{{ $color->code }}</code></td>
                                                <td><span
                                                        class="fw-bold">{{ number_format($color->total_views ?? 0) }}</span>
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

                {{-- Top Colors by Revenue --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-chart-line me-1"></i> Top Colors by Revenue
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>#</th>
                                            <th>Color</th>
                                            <th>Hex</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topRevenueColors ?? [] as $index => $color)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div
                                                            style="width: 25px; height: 25px; background-color: {{ $color->code }}; border-radius: 50%; border: 1px solid #ddd;">
                                                        </div>
                                                        <span>{{ $color->name }}</span>
                                                    </div>
                                                </td>
                                                <td><code>{{ $color->code }}</code></td>
                                                <td class="text-success fw-bold">
                                                    ${{ number_format($color->total_revenue ?? 0, 2) }}</td>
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
                {{-- Most Used Colors --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-package me-1"></i> Most Used Colors
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>#</th>
                                            <th>Color</th>
                                            <th>Hex</th>
                                            <th>Usage Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($mostUsedColors ?? [] as $index => $color)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div
                                                            style="width: 25px; height: 25px; background-color: {{ $color->code }}; border-radius: 50%; border: 1px solid #ddd;">
                                                        </div>
                                                        <span>{{ $color->name }}</span>
                                                    </div>
                                                </td>
                                                <td><code>{{ $color->code }}</code></td>
                                                <td><span class="badge bg-info">{{ number_format($color->usage_count) }}
                                                        products</span></td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 table-empty">
                                                    <i class="ti ti-package-off panel-u4-icon-48"></i>
                                                    <p class="mt-2">No usage data available</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pending Approval Colors --}}
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-clock me-1"></i> Pending Approval Colors
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap mb-0">
                                    <thead class="bg-dark-subtle">
                                        <tr>
                                            <th>Color Name</th>
                                            <th>Hex Code</th>
                                            <th>Requested By</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($pendingColors ?? [] as $color)
                                            <tr>
                                                <td><strong>{{ $color->name }}</strong></td>
                                                <td>
                                                    <code>{{ $color->code }}</code>
                                                    <div
                                                        style="width: 20px; height: 20px; background-color: {{ $color->code }}; border-radius: 50%; display: inline-block; margin-left: 5px; border: 1px solid #ddd;">
                                                    </div>
                                                </td>
                                                <td>
                                                    @if ($color->requested_by)
                                                        Vendor #{{ $color->requested_by }}
                                                    @else
                                                        <span class="text-muted">System</span>
                                                    @endif
                                                </td>
                                                <td>{{ $color->created_at->format('M d, Y') }}</td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-success"
                                                            onclick="approveColor({{ $color->id }})" title="Approve">
                                                            <i class="ti ti-check"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-danger"
                                                            onclick="showRejectModal({{ $color->id }}, '{{ $color->name }}')"
                                                            title="Reject">
                                                            <i class="ti ti-x"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4 table-empty">
                                                    <i class="ti ti-circle-check panel-u4-icon-48"></i>
                                                    <p class="mt-2">No pending colors</p>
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
                {{-- Color Summary --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="ti ti-chart-pie me-1"></i> Color Summary
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 text-center">
                                    <div class="bg-primary-subtle rounded p-3">
                                        <h3 class="text-primary mb-0">{{ $approvedCount ?? 0 }}</h3>
                                        <p class="text-muted mb-0">Approved</p>
                                    </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <div class="bg-warning-subtle rounded p-3">
                                        <h3 class="text-warning mb-0">{{ $pendingCount ?? 0 }}</h3>
                                        <p class="text-muted mb-0">Pending</p>
                                    </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <div class="bg-danger-subtle rounded p-3">
                                        <h3 class="text-danger mb-0">{{ $rejectedCount ?? 0 }}</h3>
                                        <p class="text-muted mb-0">Rejected</p>
                                    </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <div class="bg-info-subtle rounded p-3">
                                        <h3 class="text-info mb-0">{{ $featuredColors ?? 0 }}</h3>
                                        <p class="text-muted mb-0">Featured</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick Actions --}}
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-footer d-flex gap-3">
                            <a href="{{ route('admin.colors.create') }}" class="btn btn-primary">
                                <i class="ti ti-plus me-1"></i> Add New Color
                            </a>
                            <a href="{{ route('admin.colors.index') }}" class="btn btn-secondary">
                                <i class="ti ti-list me-1"></i> Manage Colors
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
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('adminpanel/assets/js/pages/update4-admin-pages-colors-analytics-2.js') }}?v=258d7331da"
        data-u4-0="{{ json_encode((url('admin/colors')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-1="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-2="{{ json_encode((url('admin/colors')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-3="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-4="{{ json_encode(($pendingColors->pluck('id')->toArray() ?? []), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-5="{{ json_encode((route('admin.colors.bulk-action')), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"
        data-u4-6="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('adminpanel/assets/css/pages/admin-pages-colors-analytics-dde6d21631.css') }}?v=dde6d21631">
@endpush
