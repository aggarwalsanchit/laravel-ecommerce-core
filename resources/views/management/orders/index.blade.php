@extends('management.layouts.app')

@section('title', 'Orders')

@section('content')
<div class="page-content">
    <div class="page-container">
        @php
            $routePrefix = $panel === 'admin' ? 'admin' : 'vendor';
            $statusOptions = ['pending','confirmed','processing','packed','shipped','out_for_delivery','delivered','cancelled'];
            $statusClasses = [
                'pending' => 'warning',
                'confirmed' => 'info',
                'processing' => 'primary',
                'packed' => 'secondary',
                'shipped' => 'primary',
                'out_for_delivery' => 'info',
                'delivered' => 'success',
                'cancelled' => 'danger',
            ];
            $paymentClasses = [
                'unpaid' => 'danger',
                'pending' => 'warning',
                'paid' => 'success',
                'failed' => 'danger',
                'partially_refunded' => 'warning',
                'refunded' => 'secondary',
            ];
        @endphp

        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2 mb-3">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">Orders</h4>
                <p class="text-muted mb-0">Manage customer and guest orders with payment, tracking and status details.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-primary-subtle text-primary fs-12">Total on this page: {{ $orders->count() }}</span>
                <span class="badge bg-success-subtle text-success fs-12">Selected: <span id="selected-order-count" aria-live="polite">0</span></span>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-lg-5 col-md-12">
                        <label class="form-label">Search</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-search"></i></span>
                            <input class="form-control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Order number, customer, email or phone">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Order Status</label>
                        <select class="form-select" name="status">
                            <option value="">All statuses</option>
                            @foreach($statusOptions as $status)
                                <option value="{{ $status }}" @selected(request('status') === $status)>
                                    {{ \Illuminate\Support\Str::title(str_replace('_', ' ', $status)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-primary">
                                <i class="ti ti-filter me-1"></i> Apply Filter
                            </button>
                            <a class="btn btn-light" href="{{ route($panel === 'admin' ? 'admin.orders.index' : 'vendor.orders') }}">
                                <i class="ti ti-refresh me-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-1">Order List</h5>
                    <p class="text-muted mb-0">See customer, payment and shipment information at a glance.</p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2"><small class="text-muted">Selection applies to this page only.</small><button type="button" id="download-selected-orders" class="btn btn-sm btn-outline-primary" disabled><i class="ti ti-download me-1" aria-hidden="true"></i> Download selected references</button></div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-dark-subtle">
                        <tr>
                            <th style="width: 40px;">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="select-all-orders" aria-label="Select all orders on this page">
                                </div>
                            </th>
                            <th>Sr. No.</th>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Shop</th>
                            <th>Items</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Tracking</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($orders as $order)
                        @php
                            $rowNumber = ($orders->firstItem() ?? 0) + $loop->index;
                            $latestPayment = $order->payments->sortByDesc('id')->first();
                            $latestShipment = $order->shipments->sortByDesc('id')->first();
                        @endphp
                        <tr>
                            <td>
                                <div class="form-check mb-0">
                                    <input class="form-check-input order-select" aria-label="Select order {{ $order->order_number }}" type="checkbox" value="{{ $order->order_number }}">
                                </div>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $rowNumber }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $order->order_number }}</div>
                                <div class="small text-muted">{{ $order->currency }} {{ number_format((float) $order->grand_total, 2) }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">
@if($order->user_id && ($panel === 'vendor' || auth('admin')->user()->hasRole('super_admin')))
<a href="{{ route($panel.'.customers.show', $order->user_id) }}">{{ $order->customer_name }}</a>
@else
{{ $order->customer_name }}
@endif
</div>
                                <div class="small text-muted">{{ $order->customer_email ?: 'N/A' }}</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @if($order->user_id)
                                        <span class="badge bg-success-subtle text-success">Registered</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Guest</span>
                                    @endif
                                    @if($order->customer_phone)
                                        <span class="badge bg-light text-dark">{{ trim(($order->customer_phone_code ? $order->customer_phone_code . ' ' : '') . $order->customer_phone) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $order->shop?->shop_name ?? 'N/A' }}</div>
                                @if($panel === 'admin')
                                    <div class="small text-muted">{{ $order->shop?->shop_slug ?: '—' }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-info-subtle text-info">{{ $order->items_count }} item{{ $order->items_count == 1 ? '' : 's' }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $order->currency }} {{ number_format((float) $order->grand_total, 2) }}</div>
                                <div class="small text-muted">Paid: {{ number_format((float) $order->paid_amount, 2) }}</div>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <span class="badge bg-{{ $paymentClasses[$order->payment_status] ?? 'secondary' }}-subtle text-{{ $paymentClasses[$order->payment_status] ?? 'secondary' }}">
                                        {{ \Illuminate\Support\Str::title(str_replace('_', ' ', $order->payment_status)) }}
                                    </span>
                                    @if($latestPayment)
                                        <small class="text-muted">
                                            {{ strtoupper($latestPayment->payment_method ?? 'N/A') }}
                                            @if($latestPayment->display_transaction_id)
                                                · Txn: {{ $latestPayment->display_transaction_id }}
                                            @endif
                                        </small>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($latestShipment)
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge bg-primary-subtle text-primary">
                                            {{ \Illuminate\Support\Str::title(str_replace('_', ' ', $latestShipment->status ?: 'tracking added')) }}
                                        </span>
                                        <small class="text-muted">{{ $latestShipment->carrier ?: 'Manual shipment' }}</small>
                                        @if($latestShipment->tracking_number)
                                            <small class="text-muted">{{ $latestShipment->tracking_number }}</small>
                                        @endif
                                    </div>
                                @else
                                    <span class="badge bg-light text-dark">Not added</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $statusClasses[$order->status] ?? 'secondary' }}-subtle text-{{ $statusClasses[$order->status] ?? 'secondary' }}">
                                    {{ \Illuminate\Support\Str::title(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $order->created_at?->format('d M Y') }}</div>
                                <div class="small text-muted">{{ $order->created_at?->format('h:i A') }}</div>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-soft-primary" href="{{ route($routePrefix . '.orders.show', $order) }}">
                                    <i class="ti ti-eye me-1"></i> View Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-5 table-empty">
                                <div class="d-flex flex-column align-items-center gap-2">
                                    <i class="ti ti-package fs-1 text-muted"></i>
                                    <div>No orders found.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">
                {{ $orders->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectAll = document.getElementById('select-all-orders');
        const checkboxes = Array.from(document.querySelectorAll('.order-select'));
        const counter = document.getElementById('selected-order-count');

        function updateSelectedCount() {
            const selected = checkboxes.filter(cb => cb.checked).length;
            counter.textContent = selected;
            if (selectAll) {
                selectAll.checked = checkboxes.length > 0 && selected === checkboxes.length;
                selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
                selectAll.disabled = checkboxes.length === 0;
            }
            document.getElementById('download-selected-orders').disabled = selected === 0;
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
                updateSelectedCount();
            });
        }

        document.getElementById('download-selected-orders').addEventListener('click', () => {
            const references = checkboxes.filter(cb => cb.checked).map(cb => cb.value);
            if (!references.length) return;
            const url = URL.createObjectURL(new Blob([references.join('\n') + '\n'], {type:'text/plain;charset=utf-8'}));
            const link = document.createElement('a'); link.href = url; link.download = 'selected-order-references.txt';
            document.body.append(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(url), 1000);
        });
        checkboxes.forEach(cb => cb.addEventListener('change', updateSelectedCount));
        updateSelectedCount();
    });
</script>
@endpush
