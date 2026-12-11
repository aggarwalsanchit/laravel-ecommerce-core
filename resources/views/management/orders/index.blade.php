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

        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
            <div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Orders</h4></div>
            <ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item">{{ $panel === 'admin' ? 'Admin' : 'Vendor' }}</li><li class="breadcrumb-item active">Orders</li></ol>
        </div>
        <div class="card" data-panel-ajax-region="orders">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h3 class="card-title mb-0">Order Management</h3>
                <button type="button" id="download-selected-orders" class="btn btn-sm btn-outline-primary" disabled><i class="ti ti-download me-1" aria-hidden="true"></i> Download selected references</button>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route($panel === 'admin' ? 'admin.orders.index' : 'vendor.orders') }}" class="row gy-2 mb-3">
                    <input type="hidden" name="status" value="{{ request('status') }}">
                    <div class="col-md-7"><div class="d-flex gap-2 align-items-center">
                        <input class="form-control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Order number, customer, email or phone" aria-label="Search orders">
                        <button type="submit" class="btn btn-primary" aria-label="Search"><i class="ti ti-search"></i></button>
                    </div></div>
                    <div class="col-md-5"><div class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">{{ in_array(request('status'), $statusOptions, true) ? \Illuminate\Support\Str::title(str_replace('_', ' ', request('status'))) : 'Filter by Status' }}</button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item {{ !request()->filled('status') ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status'=>'', 'page'=>1]) }}">All statuses</a></li>
                                @foreach($statusOptions as $status)
                                    <li><a class="dropdown-item {{ request('status') === $status ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status'=>$status, 'page'=>1]) }}">{{ \Illuminate\Support\Str::title(str_replace('_', ' ', $status)) }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                        @if(request()->filled('q') || request()->filled('status'))
                            <a class="btn btn-light" href="{{ route($panel === 'admin' ? 'admin.orders.index' : 'vendor.orders') }}">Reset</a>
                        @endif
                    </div></div>
                </form>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge bg-primary-subtle text-primary fs-12">Total on this page: {{ $orders->count() }}</span>
                    <span class="badge bg-success-subtle text-success fs-12">Selected: <span id="selected-order-count" aria-live="polite">0</span></span>
                    <small class="text-muted">Selection applies to this page only.</small>
                </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle text-nowrap mb-0">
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
                                <a class="fw-semibold text-primary text-decoration-underline" href="{{ route($routePrefix . '.orders.show', $order) }}">{{ $order->order_number }}</a>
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
                                <a class="btn btn-sm btn-soft-primary btn-icon" title="View order details" aria-label="View order details" href="{{ route($routePrefix . '.orders.show', $order) }}">
                                    <i class="ti ti-eye" aria-hidden="true"></i>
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
                <div class="mt-3 d-flex justify-content-end">
                    {{ $orders->appends(request()->query())->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('adminpanel/assets/js/pages/panel-orders-selection.js') }}?v=1" defer></script>
@endpush
