@extends('management.layouts.app')
@section('title','Checkout Payment Attempts')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading',['heading'=>'Checkout Payment Attempts','description'=>'Temporary prepaid attempts are separate from actual customer orders.'])
<div class="alert alert-info">Captured or review attempts without an order require reconciliation. Never ask a debited customer to pay again before resolving the attempt. Use <code>php artisan payments:reconcile-prepaid --attempt=UUID</code> to recheck an attempt.</div>
<div class="card"><div class="card-body"><form method="GET" class="row g-2"><div class="col-md-4"><label class="form-label" for="status">Status</label><select name="status" id="status" class="form-select"><option value="">All statuses</option>
@foreach(['initializing','pending','captured','review','completed','expired'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>
@endforeach
</select></div><div class="col-auto align-self-end"><button class="btn btn-primary">Filter</button></div></form></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="bg-dark-subtle"><tr><th>Sr.</th><th>Attempt reference</th><th>Amount</th><th>Gateway order</th><th>Payment reference</th><th>Status</th><th>Order</th><th>Created / updated</th></tr></thead><tbody>
@forelse($attempts as $attempt)
<tr><td>{{ $attempts->firstItem()+$loop->index }}</td><td class="text-break">{{ $attempt->id }}<div class="small text-muted">{{ $attempt->user_id ? 'Registered customer' : 'Guest' }}</div></td>
<td>₹{{ number_format($attempt->amount_paise/100,2) }}</td>
<td>{{ $attempt->gateway_order_id ?: '—' }}</td>
<td>{{ $attempt->gateway_payment_id ?: '—' }}<div class="small">{{ $attempt->instrument ?: '' }}</div></td>
<td><span class="badge {{ $attempt->status==='completed'?'bg-success-subtle text-success':'bg-warning-subtle text-warning' }}">{{ ucfirst($attempt->status) }}</span>
@if($attempt->financial_review)<div class="text-danger small">Financial review required</div>
@endif
@if($attempt->expires_at)<div class="small text-muted">Hold deadline: {{ $attempt->expires_at }}</div>
@endif
</td>
<td>
@if($attempt->order_number && auth('admin')->user()->can('view_all_orders'))<a href="{{ route('admin.orders.show',$attempt->order_number) }}">{{ $attempt->order_number }}</a>
@else
{{ $attempt->order_number ?: 'No order' }}
@endif
</td>
<td>{{ $attempt->created_at }}<br><small class="text-muted">{{ $attempt->updated_at }}</small></td></tr>
@empty
<tr><td colspan="8" class="text-center text-muted py-4 table-empty">No attempts found.</td></tr>
@endforelse
</tbody></table></div><div class="card-body">{{ $attempts->links('pagination::bootstrap-5') }}</div></div></div></div>
@endsection
