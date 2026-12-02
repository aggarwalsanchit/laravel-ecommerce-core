@extends('management.layouts.app')
@section('title','Payment Transactions')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading',['heading'=>'Payment Transactions','description'=>'Recorded customer payments, not seller settlements.'])
<div class="card"><div class="card-body"><form method="GET" class="row g-2 align-items-end"><div class="col-md-5"><label class="form-label" for="payment-search">Search</label><input id="payment-search" maxlength="100" class="form-control" name="q" value="{{ request('q') }}" placeholder="Order, customer or reference"></div><div class="col-md-3"><label class="form-label" for="payment-status">Status</label><select id="payment-status" class="form-select" name="status"><option value="">All statuses</option>@foreach(['pending','processing','completed','failed','cancelled','refunded','partially_refunded'] as $status)<option @selected(request('status')===$status) value="{{ $status }}">{{ ucfirst(str_replace('_',' ',$status)) }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label" for="payment-method">Method</label><select id="payment-method" class="form-select" name="method"><option value="">All methods</option>@foreach(['cod','razorpay'] as $method)<option @selected(request('method')===$method) value="{{ $method }}">{{ strtoupper($method) }}</option>@endforeach</select></div><div class="col-md-2"><div class="d-flex flex-wrap gap-2"><button class="btn btn-primary">Filter</button><a class="btn btn-light" href="{{ url()->current() }}">Reset</a></div></div></form></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="bg-dark-subtle"><tr><th>Sr. No.</th><th>Order / Shop</th><th>Customer / Products</th><th>Method / Gateway</th><th>Amount</th><th>References</th><th>Paid on</th><th>Action</th></tr></thead><tbody>
@forelse($payments as $payment)
@php($order=$payment->order)
<tr><td>{{ $payments->firstItem()+$loop->index }}</td><td>{{ $order->order_number }}<div class="text-muted">{{ $order->shop?->shop_name }}</div></td><td>{{ $order->customer_name }}@foreach($order->items as $item)<div class="small text-muted">{{ $item->product_name }} × {{ $item->quantity }}</div>@endforeach</td><td>{{ strtoupper($payment->payment_method) }}<div class="small text-muted">Gateway: {{ $payment->gateway_name ?: ($payment->payment_method === 'cod' ? 'Not applicable' : 'Not recorded') }}</div><div><span class="badge bg-{{ $payment->status==='completed'?'success':($payment->status==='failed'?'danger':'warning') }}">{{ ucfirst(str_replace('_',' ',$payment->status)) }}</span></div></td><td>{{ $payment->currency }} {{ number_format($payment->amount,2) }}</td><td>{{ $payment->display_transaction_id ?: '—' }}<div class="small text-muted">{{ $payment->gateway_reference }}</div></td><td>{{ $payment->paid_at?->format('d M Y, h:i:s A T') ?: 'Not recorded' }}</td><td>@if($panel==='vendor' || auth('admin')->user()->can('view_all_orders'))<a class="btn btn-sm btn-soft-primary" href="{{ route($panel.'.orders.show',$order) }}">View order</a>@endif
@if($panel==='admin' && auth('admin')->user()->hasRole('super_admin') && $payment->payment_method==='razorpay' && !$payment->shared_gateway_payment_id)<a class="btn btn-sm btn-light" href="{{ route('admin.refunds.show',$payment) }}">Refunds</a>@endif<details class="mt-2"><summary class="text-primary">Payment details</summary><div class="small mt-2 text-wrap" style="min-width:240px">
<dl class="mb-2">
<dt>Payment record ID</dt><dd>{{ $payment->id }}</dd>
@if($payment->shared_gateway_payment_id)<dt>Allocation</dt><dd>One shared customer payment; amount shown is this shop's allocation.</dd>@endif
<dt>Payment instrument</dt><dd>{{ $payment->checkoutAttempt?->instrument ?: 'Not recorded' }}</dd><dt>Transaction ID</dt><dd class="text-break">{{ $payment->display_transaction_id ?: 'Not recorded' }}</dd>
<dt>Gateway order / collection reference</dt><dd class="text-break">{{ $payment->gateway_reference ?: 'Not recorded' }}</dd>
<dt>Payment record amount</dt><dd>{{ $payment->currency }} {{ number_format($payment->amount,2) }}</dd>
<dt>Order total / gross paid / refunded</dt><dd>{{ $order->currency }} {{ number_format($order->grand_total,2) }} / {{ number_format($order->paid_amount,2) }} / {{ number_format($order->refunded_amount,2) }}</dd>
<dt>Payment created</dt><dd>{{ $payment->created_at?->format('d M Y, h:i:s A T') }}</dd>
<dt>Paid at (recorded)</dt><dd>{{ $payment->paid_at?->format('d M Y, h:i:s A T') ?: 'Not recorded' }}</dd>
<dt>Refunded at (recorded)</dt><dd>{{ $payment->refunded_at?->format('d M Y, h:i:s A T') ?: 'Not recorded' }}</dd>
<dt>Last updated</dt><dd>{{ $payment->updated_at?->format('d M Y, h:i:s A T') }}</dd>
@if($panel==='admin' && $payment->failure_reason)<dt>Failure reason</dt><dd>{{ $payment->failure_reason }}</dd>@endif
</dl>
<h6>Refund records</h6>
@forelse($refunds->get($payment->id,collect()) as $refund)
<div class="border rounded p-2 mb-2"><strong>{{ $payment->currency }} {{ number_format($refund->amount_paise/100,2) }}</strong> · {{ ucfirst($refund->status) }}<div class="text-break">{{ $refund->gateway_refund_id ?: 'Reference pending' }}</div><div>{{ $refund->created_at }}</div></div>
@empty<p class="text-muted">No refund records.</p>@endforelse
</div></details></td></tr>
@empty<tr><td colspan="8" class="text-center py-4 table-empty">No payment records found.</td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $payments->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
