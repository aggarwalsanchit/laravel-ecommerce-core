@extends('management.layouts.app')

@section('title', 'Order Details')

@section('content')
<div class="page-content" data-panel-ajax-region="order-detail">
    <div class="page-container">
        @php
            $routePrefix = $panel === 'admin' ? 'admin' : 'vendor';
            $next = \App\Services\OrderWorkflow::NEXT[$order->status] ?? null;
            $money = fn($value) => $order->currency . ' ' . number_format((float) $value, 2);
            $statusClasses = [
                'pending' => 'warning',
                'confirmed' => 'info',
                'processing' => 'primary',
                'packed' => 'secondary',
                'shipped' => 'primary',
                'out_for_delivery' => 'info',
                'delivered' => 'success',
                'cancelled' => 'danger',
                'unpaid' => 'danger',
                'paid' => 'success',
                'failed' => 'danger',
                'refunded' => 'secondary',
                'partially_refunded' => 'warning',
                'completed' => 'success',
                'manual' => 'primary',
                'pending_payment' => 'warning',
                'fulfilled' => 'success',
            ];
            $badgeClass = function ($value) use ($statusClasses) {
                $key = strtolower((string) $value);
                $tone = $statusClasses[$key] ?? 'secondary';
                return 'bg-' . $tone . '-subtle text-' . $tone;
            };
            $formatLabel = fn($value) => \Illuminate\Support\Str::title(str_replace('_', ' ', (string) $value));
            $imageUrl = function ($path) {
                if (!$path) {
                    return null;
                }
                if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) {
                    return $path;
                }
                return asset('storage/' . ltrim($path, '/'));
            };
        @endphp

        <div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-3 mb-3">
            <div class="flex-grow-1">
                <h4 class="fs-18 text-uppercase fw-bold mb-0">Order Details</h4>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <span class="badge bg-dark-subtle text-dark fs-12">{{ $order->order_number }}</span>
                    <span class="badge {{ $badgeClass($order->status) }} fs-12">{{ $formatLabel($order->status) }}</span>
                    <span class="badge {{ $badgeClass($order->payment_status) }} fs-12">Payment: {{ $formatLabel($order->payment_status) }}</span>
                    <span class="badge {{ $badgeClass($order->fulfillment_status ?: 'pending') }} fs-12">Fulfillment: {{ $formatLabel($order->fulfillment_status ?: 'pending') }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-light" href="{{ route($panel === 'admin' ? 'admin.orders.index' : 'vendor.orders') }}">
                    <i class="ti ti-arrow-left me-1"></i> Back to orders
                </a>
                <a class="btn btn-primary" href="{{ route($panel.'.orders.receipt',$order) }}"><i class="ti ti-file-download me-1"></i> Download PDF</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-uppercase fw-semibold fs-12 mb-2">Order total</p>
                        <h4 class="mb-1">{{ $money($order->grand_total) }}</h4>
                        <small class="text-muted">Subtotal {{ $money($order->subtotal) }}</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-uppercase fw-semibold fs-12 mb-2">Amount paid</p>
                        <h4 class="mb-1 text-success">{{ $money($order->paid_amount) }}</h4>
                        <small class="text-muted">Refunded {{ $money($order->refunded_amount) }}</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-uppercase fw-semibold fs-12 mb-2">Items</p>
                        <h4 class="mb-1">{{ $order->items->sum('quantity') }}</h4>
                        <small class="text-muted">Across {{ $order->items->count() }} line item{{ $order->items->count() === 1 ? '' : 's' }}</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted text-uppercase fw-semibold fs-12 mb-2">Tracking</p>
                        <h4 class="mb-1">{{ $order->shipments->count() }}</h4>
                        <small class="text-muted">Shipment record{{ $order->shipments->count() === 1 ? '' : 's' }}</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Customer Details</h5></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h6 class="mb-1">{{ $order->customer_name }}</h6>
                                @if($order->user_id && $order->user && ($panel === 'vendor' || auth('admin')->user()->hasRole('super_admin')))
                                    <a class="btn btn-sm btn-soft-primary my-2" href="{{ route($panel.'.customers.show', $order->user_id) }}"><i class="ti ti-user me-1"></i> View Customer Profile</a>
                                @endif
                                <p class="text-muted mb-0">{{ $order->customer_email ?: 'No email available' }}</p>
                            </div>
                            @if($order->user_id)
                                <span class="badge bg-success-subtle text-success">Registered User</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Guest Order</span>
                            @endif
                        </div>
                        <div class="row g-2">
                            <div class="col-12">
                                <div class="p-2 rounded bg-light-subtle border">
                                    <small class="text-muted d-block">Phone</small>
                                    <span class="fw-medium">{{ trim(($order->customer_phone_code ? $order->customer_phone_code . ' ' : '') . ($order->customer_phone ?: 'N/A')) }}</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="p-2 rounded bg-light-subtle border">
                                    <small class="text-muted d-block">Order source</small>
                                    <span class="fw-medium">{{ $formatLabel($order->source ?: ($order->user_id ? 'registered_checkout' : 'guest_checkout')) }}</span>
                                </div>
                            </div>
                            @if($order->customer_note)
                                <div class="col-12">
                                    <div class="p-2 rounded bg-warning-subtle border border-warning-subtle">
                                        <small class="text-muted d-block">Customer note</small>
                                        <span class="fw-medium">{{ $order->customer_note }}</span>
                                    </div>
                                </div>
                            @endif
                            @if($order->admin_note)
                                <div class="col-12">
                                    <div class="p-2 rounded bg-info-subtle border border-info-subtle">
                                        <small class="text-muted d-block">Admin note</small>
                                        <span class="fw-medium">{{ $order->admin_note }}</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Shipping Address</h5></div>
                    <div class="card-body">
                        @if($order->shippingAddress)
                            <h6 class="mb-1">{{ $order->shippingAddress->full_name ?: $order->customer_name }}</h6>
                            <p class="mb-1">{{ $order->shippingAddress->email ?: $order->customer_email }}</p>
                            <p class="mb-1">{{ trim(($order->shippingAddress->phone_code ? $order->shippingAddress->phone_code . ' ' : '') . ($order->shippingAddress->phone ?: $order->customer_phone)) }}</p>
                            <p class="mb-0 text-muted">{{ $order->shippingAddress->formatted }}</p>
                        @else
                            <p class="text-muted mb-0">Shipping address not available.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Billing Address</h5></div>
                    <div class="card-body">
                        @if($order->billingAddress)
                            <h6 class="mb-1">{{ $order->billingAddress->full_name ?: $order->customer_name }}</h6>
                            <p class="mb-1">{{ $order->billingAddress->email ?: $order->customer_email }}</p>
                            <p class="mb-1">{{ trim(($order->billingAddress->phone_code ? $order->billingAddress->phone_code . ' ' : '') . ($order->billingAddress->phone ?: $order->customer_phone)) }}</p>
                            <p class="mb-0 text-muted">{{ $order->billingAddress->formatted }}</p>
                        @else
                            <p class="text-muted mb-0">Billing address not available.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Order Summary</h5></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Order No.</span><span class="fw-semibold">{{ $order->order_number }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Invoice No.</span><span class="fw-semibold">{{ $order->invoice_number ?: 'N/A' }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Shop</span><span class="fw-semibold">{{ $order->shop?->shop_name ?: 'N/A' }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Coupon</span><span class="fw-semibold">{{ $order->coupon_code ?: 'N/A' }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Placed On</span><span class="fw-semibold">{{ $order->created_at?->format('d M Y, h:i A') }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Confirmed On</span><span class="fw-semibold">{{ $order->confirmed_at?->format('d M Y, h:i A') ?: 'N/A' }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Delivered On</span><span class="fw-semibold">{{ $order->delivered_at?->format('d M Y, h:i A') ?: 'N/A' }}</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Amount Breakdown</h5></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Subtotal</span><span class="fw-semibold">{{ $money($order->subtotal) }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Discount</span><span class="fw-semibold text-danger">- {{ $money($order->discount_total) }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Shipping</span><span class="fw-semibold">{{ $money($order->shipping_total) }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Tax</span><span class="fw-semibold">{{ $money($order->tax_total) }}</span></div>
                        <hr>
                        <div class="d-flex justify-content-between py-1"><span class="fw-semibold">Grand Total</span><span class="fw-bold fs-5">{{ $money($order->grand_total) }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Paid</span><span class="fw-semibold text-success">{{ $money($order->paid_amount) }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Refunded</span><span class="fw-semibold text-danger">{{ $money($order->refunded_amount) }}</span></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Payment Details</h5></div>
                    <div class="card-body">
                        @forelse($order->payments as $payment)
                            <div class="border rounded p-3 mb-2">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <h6 class="mb-1 text-uppercase">{{ $payment->payment_method }}</h6>
                                        <p class="mb-1 text-muted">Gateway: {{ $payment->gateway_name ?: 'N/A' }}</p>
                                    </div>
                                    <span class="badge {{ $badgeClass($payment->status) }}">{{ $formatLabel($payment->status) }}</span>
                                </div>
                                <div class="small mt-2">
                                    <div><span class="text-muted">Amount:</span> {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</div>
                                    <div><span class="text-muted">Transaction ID:</span> {{ $payment->display_transaction_id ?: 'N/A' }}</div>
                                    <div><span class="text-muted">Gateway Ref:</span> {{ $payment->gateway_reference ?: 'N/A' }}</div>
                                    <div><span class="text-muted">Paid At:</span> {{ $payment->paid_at?->format('d M Y, h:i A') ?: 'N/A' }}</div>
                                    @if($payment->failure_reason)
                                        <div class="text-danger"><span class="text-muted">Failure:</span> {{ $payment->failure_reason }}</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-muted mb-0">No payment records found.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-1">Ordered Items</h5>
                    <p class="text-muted mb-0">Complete line item details including image, product, variant, size, color and pricing.</p>
                </div>
                <span class="badge bg-info-subtle text-info">{{ $order->items->count() }} line item{{ $order->items->count() === 1 ? '' : 's' }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-dark-subtle">
                        <tr>
                            <th>Sr. No.</th>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Variant / Attributes</th>
                            <th>Qty</th>
                            <th>Price Details</th>
                            <th>Item Status</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($order->items as $item)
                            @php
                                $itemImage = $imageUrl($item->product_image);
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="flex-shrink-0">
                                            @if($itemImage)
                                                <img src="{{ $itemImage }}" alt="{{ $item->product_name }}" class="rounded border" style="width: 64px; height: 64px; object-fit: cover;">
                                            @else
                                                <div class="rounded border d-flex align-items-center justify-content-center bg-light text-muted" style="width: 64px; height: 64px;">
                                                    <i class="ti ti-photo"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $item->product_name }}</div>
                                            @if($item->product)
                                                <small class="text-muted">Linked product: {{ $item->product->name }}</small>
                                            @endif
                                            @if(!empty($item->notes))
                                                <div class="small text-muted mt-1">{{ $item->notes }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-semibold">{{ $item->product_sku ?: 'N/A' }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <div><span class="text-muted">Variant:</span> <span class="fw-semibold">{{ $item->variant_label ?: 'Default product' }}</span></div>
                                        <div><span class="text-muted">Color:</span> <span class="fw-semibold">{{ $item->color?->name ?: 'N/A' }}</span></div>
                                        <div><span class="text-muted">Size:</span> <span class="fw-semibold">{{ $item->size?->name ?: 'N/A' }}</span></div>
                                        @if(!empty($item->options['variant_id']))
                                            <div><span class="text-muted">Variant ID:</span> <span class="fw-semibold">{{ $item->options['variant_id'] }}</span></div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $item->quantity }}</div>
                                    <small class="text-muted">Shipped: {{ (int) $item->quantity_shipped }}</small><br>
                                    <small class="text-muted">Refunded: {{ (int) $item->quantity_refunded }}</small>
                                </td>
                                <td>
                                    <div><span class="text-muted">Unit Price:</span> <span class="fw-semibold">{{ $money($item->unit_price) }}</span></div>
                                    <div><span class="text-muted">Discount:</span> <span class="fw-semibold text-danger">{{ $money($item->discount_amount ?? 0) }}</span></div>
                                    <div><span class="text-muted">Tax:</span> <span class="fw-semibold">{{ $money($item->tax_amount ?? 0) }}</span></div>
                                </td>
                                <td>
                                    <span class="badge {{ $badgeClass($item->item_status ?: 'pending') }}">{{ $formatLabel($item->item_status ?: 'pending') }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold">{{ $money($item->line_total) }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4 table-empty">No order items found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Shipment Tracking</h5></div>
                    <div class="card-body">
                        @forelse($order->shipments as $shipment)
                            <div class="border rounded p-3 mb-3">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                    <h6 class="mb-0">{{ $shipment->carrier ?: 'Manual Shipment' }}</h6>
                                    <span class="badge {{ $badgeClass($shipment->status ?: 'pending') }}">{{ $formatLabel($shipment->status ?: 'pending') }}</span>
                                </div>
                                <div class="row g-2 small">
                                    <div class="col-md-6"><span class="text-muted">Tracking Number:</span> {{ $shipment->tracking_number ?: 'N/A' }}</div>
                                    <div class="col-md-6"><span class="text-muted">Service Level:</span> {{ $formatLabel($shipment->service_level ?: 'manual') }}</div>
                                    <div class="col-md-6"><span class="text-muted">Shipped At:</span> {{ $shipment->shipped_at?->format('d M Y, h:i A') ?: 'N/A' }}</div>
                                    <div class="col-md-6"><span class="text-muted">Estimated Delivery:</span> {{ $shipment->estimated_delivery_at?->format('d M Y') ?: 'N/A' }}</div>
                                    <div class="col-md-6"><span class="text-muted">Delivered At:</span> {{ $shipment->delivered_at?->format('d M Y, h:i A') ?: 'N/A' }}</div>
                                    <div class="col-md-6"><span class="text-muted">Shipping Cost:</span> {{ $shipment->shipping_cost !== null ? $money($shipment->shipping_cost) : 'N/A' }}</div>
                                </div>
                                @if(str_starts_with((string) $shipment->tracking_url, 'https://'))
                                    <a href="{{ $shipment->tracking_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-soft-primary mt-3">
                                        <i class="ti ti-truck-delivery me-1"></i> Track Shipment
                                    </a>
                                @endif
                            </div>
                        @empty
                            <p class="text-muted">No shipment tracking has been added yet.</p>
                        @endforelse

                        @if(in_array($order->status, ['packed','shipped','out_for_delivery']) && auth($panel)->user()->can($panel === 'admin' ? 'update_all_orders' : 'update_order_status'))
                            <hr>
                            <h6 class="mb-3">Add / Update Manual Tracking</h6>
                            @php $manual = $order->shipments->firstWhere('service_level', 'manual'); @endphp
                            <form data-panel-ajax-mutation method="POST" action="{{ route($routePrefix . '.orders.tracking', $order) }}" class="row g-3">
                                @csrf
                                <div class="col-md-6">
                                    <label class="form-label">Courier</label>
                                    <input class="form-control" name="carrier" value="{{ old('carrier', $manual?->carrier) }}" required maxlength="100">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tracking Number</label>
                                    <input class="form-control" name="tracking_number" value="{{ old('tracking_number', $manual?->tracking_number) }}" required maxlength="100">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Tracking URL</label>
                                    <input class="form-control" name="tracking_url" value="{{ old('tracking_url', $manual?->tracking_url) }}" maxlength="255" placeholder="https://example.com/track/...">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Estimated Delivery</label>
                                    <input class="form-control" type="date" name="estimated_delivery_at" value="{{ old('estimated_delivery_at', $manual?->estimated_delivery_at?->format('Y-m-d')) }}">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i> Save Tracking</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Status Timeline</h5></div>
                    <div class="card-body">
                        @forelse($order->statusHistory as $event)
                            <div class="d-flex gap-3 pb-3 mb-3 border-bottom">
                                <div class="flex-shrink-0">
                                    <span class="avatar-sm d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary">
                                        <i class="ti ti-history"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between flex-wrap gap-2">
                                        <div>
                                            <div class="fw-semibold">{{ $formatLabel($event->field ?: 'status') }} updated to {{ $formatLabel($event->to) }}</div>
                                            <div class="small text-muted">
                                                @if($event->from)
                                                    From {{ $formatLabel($event->from) }} →
                                                @endif
                                                By {{ $formatLabel($event->changed_by_type ?: 'system') }}
                                            </div>
                                        </div>
                                        <small class="text-muted">{{ $event->created_at?->format('d M Y, h:i A') }}</small>
                                    </div>
                                    @if($event->note)
                                        <div class="small mt-2 text-muted">{{ $event->note }}</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-muted mb-0">No status history available.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="mb-0">Order Actions</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-xl-6">
                        @if($next && auth($panel)->user()->can($panel === 'admin' ? 'update_all_orders' : 'update_order_status'))
                            <div class="border rounded p-3 h-100">
                                <h6 class="mb-2">Advance Order Status</h6>
                                <p class="text-muted mb-3">Move this order to the next workflow status.</p>
                                <form data-panel-ajax-mutation method="POST" action="{{ route($routePrefix . '.orders.update-status', $order) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $next }}">
                                    <button class="btn btn-primary">
                                        <i class="ti ti-arrow-big-right-lines me-1"></i> Mark {{ $formatLabel($next) }}
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                    <div class="col-xl-6">
                        @if($panel === 'admin' && auth('admin')->user()->hasRole('super_admin') && auth('admin')->user()->can('view_payments') && $order->status === 'delivered' && $order->payment_status === 'unpaid' && $order->payments()->where('payment_method', 'cod')->where('status', 'pending')->exists())
                            <div class="border rounded p-3 h-100">
                                <h6 class="mb-2">Confirm COD Collection</h6>
                                <p class="text-muted mb-3">Use this only after receiving the actual cash payment from the customer.</p>
                                <form method="POST" action="{{ route('admin.payments.collect', $order) }}" class="row g-2">
                                    @csrf
                                    <div class="col-12">
                                        <label class="form-label">Collection reference</label>
                                        <input class="form-control" name="reference" required maxlength="100">
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-success"><i class="ti ti-cash me-1"></i> Confirm COD Collection</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>

                @if(auth($panel)->user()->can($panel === 'admin' ? 'update_all_orders' : 'update_order_status') && app(\App\Services\OrderCancellation::class)->eligible($order, true))
                    <div class="border rounded p-3 mt-3">
                        <h6 class="mb-2 text-danger">Cancel Order</h6>
                        <p class="text-muted mb-3">Cancellation restores inventory where applicable. Use a clear reason for the audit trail.</p>
                        <form method="POST" action="{{ route($routePrefix . '.orders.cancel', $order) }}">
                            @csrf
                            <label class="form-label" for="cancellation_reason">Cancellation reason</label>
                            <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" rows="3" required maxlength="500"></textarea>
                            <button class="btn btn-danger mt-3"><i class="ti ti-circle-x me-1"></i> Cancel Order</button>
                        </form>
                    </div>
                @endif

                @if($order->status === 'cancelled')
                    <div class="alert alert-warning mt-3 mb-0">
                        <div class="fw-semibold">Cancellation reason</div>
                        <div>{{ $order->cancellation_reason ?: 'No reason recorded.' }}</div>
                        @if(in_array($order->payment_status, ['paid', 'partially_refunded']))
                            <div class="mt-2">Refund may still be outstanding. An authorized administrator should review the payment and complete any remaining refund.</div>
                            @if($panel === 'admin' && auth('admin')->user()->hasRole('super_admin') && auth('admin')->user()->can('view_payments') && $order->payments->first())
                                <a class="btn btn-sm btn-primary mt-2" href="{{ route('admin.refunds.show', $order->payments()->first()) }}">Manage Refund</a>
                            @endif
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
