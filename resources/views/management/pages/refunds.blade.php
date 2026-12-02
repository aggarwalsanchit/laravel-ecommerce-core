@extends('management.layouts.app')
@section('title','Payment Refunds')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Payment Refunds', 'description' => 'Review and manage payment refunds.'])
<div class="card"><div class="card-body"><h5 class="card-title">Payment #{{ $payment->id }}</h5>
<a href="{{ route('admin.payments.index') }}">Back to payments</a>
<p>Original amount: {{ $payment->currency }} {{ $payment->amount }} | {{ $payment->status }}</p>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
<form method="POST" action="{{ route('admin.refunds.sync',$payment) }}">@csrf<button class="btn btn-secondary">Synchronize gateway refunds</button></form>
@if(in_array($payment->status,['completed','partially_refunded']))
<form method="POST" action="{{ route('admin.refunds.store',$payment) }}" class="mt-3">@csrf
<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
<label>Refund amount (INR)<input class="form-control" type="number" name="amount" min="0.01" step="0.01" required></label>
<label>Reason<textarea class="form-control" name="reason" maxlength="500" required></textarea></label>
<label>Confirm admin password<input class="form-control" type="password" name="password" autocomplete="current-password" required></label>
<p>Refunds cannot be undone. An uncertain submission must be reconciled before another refund.</p><button class="btn btn-danger">Submit refund</button></form>@endif
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Reference</th><th>Amount (INR)</th><th>Status</th><th>Reason</th><th>Admin ID</th><th>Date</th></tr></thead><tbody>@foreach($refunds as $refund)<tr><td>{{ $refund->gateway_refund_id ?? $refund->request_key }}</td><td>{{ number_format($refund->amount_paise/100,2) }}</td><td>{{ $refund->status }}</td><td>{{ $refund->reason }}</td><td>{{ $refund->admin_id }}</td><td>{{ $refund->created_at }}</td></tr>@endforeach</tbody></table></div><div class="mt-3">{{ $refunds->links('pagination::bootstrap-5') }}</div></div></div></div></div>
@endsection
