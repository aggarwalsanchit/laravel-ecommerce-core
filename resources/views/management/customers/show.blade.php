@extends('management.layouts.app')
@section('title','Customer Details')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-center gap-2 mb-3"><div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Customer Details</h4><p class="text-muted mb-0">{{ $customer->name }}</p></div><a class="btn btn-light" href="{{ route($panel.'.customers.index') }}"><i class="ti ti-arrow-left"></i> Back to customers</a></div>
<div class="row g-3 mb-3"><div class="col-md-6"><div class="card h-100"><div class="card-header"><h5 class="mb-0">Customer Information</h5></div><div class="card-body"><h5>{{ $customer->name }}</h5><p>{{ $customer->email }}</p>
@if($panel==='admin')
<p>Phone: {{ $customer->phone_code }} {{ $customer->phone }}</p><p>Registered: {{ $customer->created_at?->format('d M Y, H:i') }}</p><p>Email verified: {{ $customer->email_verified_at?'Yes':'No' }}</p><p>Last login: {{ $customer->last_login_at?->format('d M Y, H:i') ?? 'Not recorded' }}</p><span class="badge bg-{{ $customer->is_active?'success':'danger' }}">{{ $customer->is_active?'Active':'Inactive' }}</span>
@else
<p class="text-muted">Contact and delivery details from your shop's orders appear below.</p>
@endif
</div></div></div><div class="col-md-6"><div class="card h-100"><div class="card-header"><h5 class="mb-0">Order Summary</h5></div><div class="card-body"><p class="text-muted">{{ $panel==='vendor'?'Orders from your shop':'All customer orders' }}</p><h3 class="text-primary">{{ $orders->total() }}</h3></div></div></div></div>
@if($panel==='admin')
<div class="card mb-3"><div class="card-header"><h5 class="mb-0">Saved Addresses</h5></div><div class="card-body row g-3">
@forelse($addresses as $address)
<div class="col-md-6"><div class="border rounded p-3"><strong>{{ $address->label ?: 'Address' }} — {{ $address->first_name }} {{ $address->last_name }}</strong><p>{{ $address->phone_code }} {{ $address->phone }}</p><p class="mb-0">{{ $address->address_line_1 }}, {{ $address->address_line_2 }} {{ $address->city }}, {{ $address->state?->name }} {{ $address->postal_code }}, {{ $address->country?->name }}</p></div></div>
@empty
<p class="text-muted">No saved addresses.</p>
@endforelse
</div></div>
@endif
<div class="row g-3 mb-3">@foreach(['Total paid'=>$paymentTotals->paid,'Total refunded'=>$paymentTotals->refunded,'Net paid'=>$paymentTotals->paid-$paymentTotals->refunded] as $label=>$amount)<div class="col-md-4"><div class="card card-body"><small class="text-muted">{{ $label }}</small><h3 class="text-primary">₹{{ number_format($amount,2) }}</h3></div></div>@endforeach</div>
<div class="card"><div class="card-header"><h5 class="mb-0">Order History</h5></div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="bg-dark-subtle"><tr><th>Sr. No.</th><th>Order</th><th>Shop</th><th>Items</th><th>Total</th><th>Paid</th><th>Refunded</th><th>Payment</th><th>Status</th><th>Date</th><th>Action</th></tr></thead><tbody>
@forelse($orders as $order)
<tr><td>{{ $orders->firstItem()+$loop->index }}</td><td><a href="{{ route($panel.'.orders.show',$order) }}">{{ $order->order_number }}</a></td><td>{{ $order->shop?->shop_name }}</td><td>{{ $order->items_count }}</td><td>{{ $order->currency }} {{ $order->grand_total }}</td><td>{{ $order->paid_amount }}</td><td>{{ $order->refunded_amount }}</td><td><span class="badge bg-{{ $order->payment_status==='paid'?'success':'warning' }}">{{ str_replace('_',' ',$order->payment_status) }}</span></td><td><span class="badge bg-{{ $order->status==='delivered'?'success':($order->status==='cancelled'?'danger':'primary') }}">{{ str_replace('_',' ',$order->status) }}</span></td><td>{{ $order->created_at?->format('d M Y') }}</td><td><a class="btn btn-sm btn-soft-primary" href="{{ route($panel.'.orders.show',$order) }}">View order</a></td></tr>
<tr><td colspan="11" class="bg-light-subtle p-3"><div class="row g-3">
<div class="col-12"><div class="border rounded p-3"><h6>Products and payment history</h6>@foreach($order->items as $item)<div>{{ $item->product_name }} · {{ $item->variant_label }} × {{ $item->quantity }} — {{ $order->currency }} {{ $item->line_total }}</div>@endforeach @foreach($order->payments as $payment)<div class="mt-2"><strong>{{ strtoupper($payment->payment_method) }}</strong> · {{ $payment->currency }} {{ $payment->amount }} · {{ $payment->status }} · {{ $payment->paid_at?->format('d M Y H:i') ?: 'Not paid' }} · {{ $payment->display_transaction_id ?: 'No transaction ID' }}</div>@endforeach</div></div>
<div class="col-lg-4"><div class="border rounded p-3 h-100"><h6>Order contact</h6><div>{{ $order->customer_name }}</div><div>{{ $order->customer_email }}</div><div>{{ $order->customer_phone_code }} {{ $order->customer_phone }}</div></div></div>
@foreach(['Shipping address'=>$order->shippingAddress,'Billing address'=>$order->billingAddress] as $label=>$address)
<div class="col-lg-4"><div class="border rounded p-3 h-100"><h6>{{ $label }}</h6>
@if($address)
<div class="fw-semibold">{{ $address->full_name }}</div><div>{{ $address->company }}</div><div>{{ $address->email }}</div><div>{{ $address->phone_code }} {{ $address->phone }}</div><div>{{ $address->address_line_1 }}</div><div>{{ $address->address_line_2 }}</div><div>{{ $address->city }}, {{ $address->state }}</div><div>{{ $address->postal_code }} — {{ $address->country }}</div>
@else
<span class="text-muted">Not recorded</span>
@endif
</div></div>
@endforeach
</div></td></tr>
@empty
<tr><td colspan="11" class="text-center text-muted py-4 table-empty">No orders found.</td></tr>
@endforelse
</tbody></table></div><div class="card-body">{{ $orders->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
