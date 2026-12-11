{{-- resources/views/admin/discounts/index.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Discounts')

@section('content')
    @php
        $admin = auth('admin')->user();
        $canEdit = $admin->can('edit_discounts');
        $canDelete = $admin->can('delete_discounts');
        $canBulk = $canEdit || $canDelete;
    @endphp
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Discounts</h4>
                </div>
                <div class="text-end">
                    <ol class="breadcrumb m-0 py-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ $websiteSettings->website_name ?? config('app.name') }}</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Discounts</li>
                    </ol>
                </div>
            </div>

            <div class="card" data-panel-ajax-region="discounts" data-bulk-url="{{ route('admin.discounts.bulk-action') }}">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="card-title mb-0">Discount Management</h3>
                    @if($admin->can('create_discounts'))
                    <a href="{{ route('admin.discounts.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-1"></i> Add Discount
                    </a>
                    @endif
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.discounts.index') }}" id="searchForm" class="row mb-3 gy-2 align-items-center panel-filter-toolbar">
                        <div class="col-lg-5">
                            <div class="input-group">
                                <input type="search" name="search" id="searchInput" class="form-control" maxlength="255" placeholder="Search by name, code or ID..." value="{{ $filters['search'] ?? '' }}" aria-label="Search discounts">
                                <button type="submit" id="searchBtn" class="btn btn-primary" aria-label="Search"><i class="ti ti-search"></i></button>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                                @foreach(['status' => ['Filter by Status', $statuses], 'type' => ['Filter by Type', $types], 'target' => ['Filter by Target', $targets]] as $key => $definition)
                                    <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] ?? '' }}">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">{{ $definition[1][$filters[$key] ?? ''] ?? $definition[0] }}</button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @foreach(['' => 'All'] + $definition[1] as $value => $label)
                                                <li><button type="button" class="dropdown-item {{ ($filters[$key] ?? '') === $value ? 'active' : '' }}" data-discount-filter="{{ $key }}" data-value="{{ $value }}">{{ $label }}</button></li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                                @if(collect($filters)->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty())
                                    <a href="{{ route('admin.discounts.index') }}" class="btn btn-outline-secondary">Clear</a>
                                @endif
                            </div>
                        </div>
                    </form>
                    @if($canBulk)
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3 panel-bulk-actions" id="discountBulkActions">
                            @if($canEdit)
                                <button type="button" class="btn btn-outline-success btn-sm" data-discount-action="activate" disabled><i class="ti ti-check"></i> Activate Selected</button>
                                <button type="button" class="btn btn-outline-warning btn-sm" data-discount-action="deactivate" disabled><i class="ti ti-x"></i> Deactivate Selected</button>
                            @endif
                            @if($canDelete)
                                <button type="button" class="btn btn-outline-danger btn-sm" data-discount-action="delete" disabled><i class="ti ti-trash"></i> Delete Selected</button>
                            @endif
                            <small class="text-muted ms-2" id="discountSelectionCount" aria-live="polite">0 selected</small>
                        </div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap mb-0 panel-discounts-table">
                            <thead class="bg-dark-subtle">
                                <tr>
                                    @if($canBulk)
                                        <th><input type="checkbox" class="form-check-input" id="selectAllDiscounts" aria-label="Select all discounts on this page"></th>
                                    @endif
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Code</th>
                                    <th>Type</th>
                                    <th>Value</th>
                                    <th>Target</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Used</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($discounts as $discount)
                                    <tr>
                                        @if($canBulk)
                                            <td><input type="checkbox" class="form-check-input discount-checkbox" value="{{ $discount->id }}" aria-label="Select {{ $discount->code }}"></td>
                                        @endif
                                        <td>{{ $discount->id }}</td>
                                        <td>{{ $discount->name }}</td>
                                        <td><strong>{{ $discount->code }}</strong></td>
                                        <td>
                                            <span
                                                class="badge bg-info">{{ str_replace('_', ' ', $discount->discount_type) }}</span>
                                        </td>
                                        <td>
                                            @if ($discount->discount_type == 'percentage')
                                                {{ $discount->discount_value }}%
                                            @elseif($discount->discount_type == 'fixed_amount')
                                                ${{ number_format($discount->discount_value, 2) }}
                                            @elseif($discount->discount_type == 'buy_x_get_y')
                                                Buy {{ $discount->buy_quantity }} Get {{ $discount->get_quantity }} Free
                                            @else
                                                Free Shipping
                                            @endif
                                        </td>
                                        <td>
                                            <span
                                                class="badge bg-secondary">{{ str_replace('_', ' ', $discount->target_type) }}</span>
                                            @if ($discount->target_type === 'products')
                                                <span class="badge bg-primary-subtle text-primary ms-1" title="Number of distinct product IDs assigned to this discount">
                                                    {{ count(array_unique($discount->target_ids ?? [])) }} {{ count(array_unique($discount->target_ids ?? [])) === 1 ? 'product' : 'products' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $discount->start_date ? \Carbon\Carbon::parse($discount->start_date)->format('Y-m-d') : '-' }}
                                        </td>
                                        <td>
                                            {{ $discount->end_date ? \Carbon\Carbon::parse($discount->end_date)->format('Y-m-d') : '-' }}
                                        </td>
                                        <td>
                                            {{ $discount->used_count }} / {{ $discount->total_usage_limit ?? '∞' }}
                                        </td>
                                        <td>
                                            @if (!$discount->status)
                                                <span class="badge bg-danger">Inactive</span>
                                            @elseif($discount->end_date && $discount->end_date < $statusAt)
                                                <span class="badge bg-warning">Expired</span>
                                            @elseif($discount->start_date && $discount->start_date > $statusAt)
                                                <span class="badge bg-info">Scheduled</span>
                                            @else
                                                <span class="badge bg-success">Active</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($canEdit)
                                            <a href="{{ route('admin.discounts.edit', $discount) }}"
                                                class="btn btn-sm btn-primary" title="Edit discount" aria-label="Edit discount">
                                                <i class="ti ti-edit"></i>
                                            </a>
                                            @endif
                                            @if($canDelete)
                                            <button type="button" class="btn btn-sm btn-danger delete-discount" title="Delete discount" aria-label="Delete discount"
                                                data-id="{{ $discount->id }}" data-delete-url="{{ route('admin.discounts.destroy', $discount) }}">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canBulk ? 12 : 11 }}" class="text-center table-empty">No matching discounts found. @if($admin->can('create_discounts')) <a href="{{ route('admin.discounts.create') }}">Create one</a> @endif</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        {{ $discounts->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('adminpanel/assets/js/pages/panel-discounts-ajax.js') }}?v=1" defer></script>
@endpush
