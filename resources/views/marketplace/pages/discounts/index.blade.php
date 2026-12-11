{{-- Legacy inactive template retained for future implementation; do not expose platform actions to vendors. --}}
@php abort(404); @endphp
{{-- resources/views/admin/discounts/index.blade.php --}}
@extends('management.layouts.app')

@section('title', 'Discounts')

@section('content')
    <div class="page-content">
        <div class="page-container">
            <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
                <div class="flex-grow-1">
                    <h4 class="fs-18 text-uppercase fw-bold mb-0">Discounts</h4>
                </div>
                <div class="text-end">
                    <a href="{{ route('admin.discounts.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus"></i> Add Discount
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap mb-0">
                            <thead class="bg-dark-subtle">
                                <tr>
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
                                            @if ($discount->status && (!$discount->end_date || $discount->end_date >= now()))
                                                <span class="badge bg-success">Active</span>
                                            @elseif(!$discount->status)
                                                <span class="badge bg-danger">Inactive</span>
                                            @else
                                                <span class="badge bg-warning">Expired</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.discounts.edit', $discount) }}"
                                                class="btn btn-sm btn-primary">
                                                <i class="ti ti-edit"></i>
                                            </a>
                                            <button class="btn btn-sm btn-danger delete-discount"
                                                data-id="{{ $discount->id }}">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center table-empty">No discounts found. <a
                                                href="{{ route('admin.discounts.create') }}">Create one</a></td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $discounts->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('adminpanel/assets/js/pages/update4-marketplace-pages-discounts-index-1.js') }}?v=45fc465d98"
        data-u4-0="{{ json_encode((csrf_token()), JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) }}"></script>
@endpush
