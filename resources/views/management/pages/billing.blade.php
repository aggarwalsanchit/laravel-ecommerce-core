@extends('management.layouts.app')
@section('title','Billing and subscriptions')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
<div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Billing and subscriptions</h4><p class="text-muted mb-0">Manage subscription plans and subscription history</p></div>
<div class="text-end"><ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item">Management</li><li class="breadcrumb-item active">Billing and subscriptions</li></ol></div></div>
<div class="card"><div class="card-body">

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert alert-danger">{{ $error }}</div>@endforeach
@php $historyTab = request()->has('subscriptions_page'); @endphp
<ul class="nav nav-tabs mb-3" role="tablist">
<li class="nav-item" role="presentation"><button class="nav-link {{ !$historyTab ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#billing-main" type="button" role="tab" aria-controls="billing-main" aria-selected="{{ !$historyTab ? 'true' : 'false' }}"><i class="ti ti-credit-card"></i> Subscription plans</button></li>
<li class="nav-item" role="presentation"><button class="nav-link {{ $historyTab ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#billing-history" type="button" role="tab" aria-controls="billing-history" aria-selected="{{ $historyTab ? 'true' : 'false' }}"><i class="ti ti-history"></i> Subscription history</button></li></ul>
<form class="d-flex flex-wrap gap-2 align-items-end mb-3" method="GET" action="{{ route($admin?'admin.billing.commission.pdf':'vendor.billing.commission.pdf') }}"><div><label class="form-label">Orders placed from</label><input class="form-control" type="date" name="from" value="{{ now()->subDays(29)->toDateString() }}" required></div><div><label class="form-label">Through</label><input class="form-control" type="date" name="to" value="{{ now()->toDateString() }}" required></div><button class="btn btn-outline-primary"><i class="ti ti-file-type-pdf"></i> Download PDF statement</button><small class="text-muted">Up to 500 orders; use CSV for larger reports.</small></form>
<div class="mb-3"><a class="btn btn-outline-primary" href="{{ route($admin?'admin.billing.commission':'vendor.billing.commission') }}"><i class="ti ti-download"></i> Commission snapshots (CSV)</a><small class="text-muted d-block">Original order allocations, not settled earnings.</small></div>
@if(!$admin && $mandate)<div class="alert alert-info">Recurring authorization: {{ $mandate->status }}. @if($mandate->status==='cancel_submitting') Cancellation response is uncertain; contact support for reconciliation. @endif</div>@endif
<div class="tab-content"><div id="billing-main" class="tab-pane fade {{ !$historyTab ? 'show active' : '' }}" role="tabpanel">
@if($admin)
<form method="POST" action="{{ route('admin.billing.store') }}" class="row g-2 mb-3">@csrf
@foreach(['name'=>'Plan name','monthly_paise'=>'Monthly price (paise)','yearly_paise'=>'Yearly price (paise)','priority'=>'Priority (0–100)'] as $key=>$label)<div class="col-md-3"><label class="form-label">{{ $label }}</label><input class="form-control" name="{{ $key }}" type="{{ $key==='name'?'text':'number' }}" required value="{{ old($key) }}"></div>@endforeach
<div><button class="btn btn-primary">Create plan</button></div></form>
@else
<div class="row g-3 mb-4">
 <div class="col-12"><div class="alert alert-info mb-0"><strong>Current billing model:</strong> {{ ucfirst($terms['billing_model']) }} &middot; {{ $terms['commission_rate'] }}% commission
 @if($activeSubscription)<br>Paid benefits expire {{ \Illuminate\Support\Carbon::parse($activeSubscription->ends_at)->format('d M Y, h:i A') }}.@endif
 </div></div>
 <div class="col-md-6"><div class="border rounded p-3 h-100">
 <h5><i class="ti ti-percentage me-1"></i> Commission based</h5>
 <h3 class="text-primary">{{ $standardCommission }}% <small class="fs-13 text-muted">per eligible sale</small></h3>
 <p>No monthly or yearly subscription fee. Standard shop commission applies to new orders without an active paid subscription.</p>
 @if($pendingGatewayPayment)<p class="text-warning">Resolve your existing subscription payment before switching.</p>
 @elseif($mandate && !in_array($mandate->status,['cancel_requested','cancelled','completed','expired']))<p class="text-warning">Cancel recurring renewals or resolve the existing mandate first.</p>
 @else<form method="POST" action="{{ route('vendor.billing.cancel') }}">@csrf<button type="submit" class="btn btn-outline-primary">Choose commission</button></form>@endif
 @if($activeSubscription)<small class="text-muted d-block mt-2">Paid benefits continue until expiry; no immediate cancellation or refund.</small>@endif
 </div></div>
 <div class="col-md-6"><div class="border rounded p-3 h-100">
 <h5><i class="ti ti-calendar me-1"></i> Subscription based</h5>
 <h3 class="text-success">0% <small class="fs-13 text-muted">sales commission while active</small></h3>
 <p>Choose a monthly or yearly plan below. Benefits and configured product priority begin only after verified payment.</p>
 <a href="#subscription-options" class="btn btn-primary">Choose subscription plan</a>
 </div></div>
</div>
@if($mandate && $mandate->gateway_id && !in_array($mandate->status,['cancel_submitting','cancel_requested','cancelled','completed','expired']))
<form method="POST" action="{{ route('vendor.billing.recurring.cancel') }}" class="mb-3">@csrf<button type="submit" class="btn btn-outline-secondary">Cancel future recurring renewals</button></form>
@endif
<h5 id="subscription-options">Available subscription plans</h5>
<p class="text-muted">Select prepaid or recurring billing. Open Subscription history to pay for a selected prepaid plan.</p>
@endif
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Plan</th><th>Monthly INR</th><th>Yearly INR</th><th>Priority</th><th>Action</th></tr></thead><tbody>
@foreach($plans as $plan)<tr><td>{{ $plan->name }}</td><td>{{ number_format($plan->monthly_paise/100,2) }}</td><td>{{ number_format($plan->yearly_paise/100,2) }}</td><td>{{ $plan->priority }}</td><td>
@if($admin)@if($plan->active)<form method="POST" action="{{ route('admin.billing.disable',$plan->id) }}">@csrf<button class="btn btn-secondary">Disable</button></form>@else Disabled @endif
@else<form method="POST" action="{{ route('vendor.billing.select') }}">@csrf<input type="hidden" name="plan_id" value="{{ $plan->id }}"><select name="cycle" class="form-select"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select><button class="btn btn-primary">Select prepaid</button><button class="btn btn-secondary" formaction="{{ route('vendor.billing.recurring') }}">Authorize recurring</button></form>@endif
</td></tr>@endforeach</tbody></table></div><div class="d-flex justify-content-end mt-3">{{ $plans->appends(request()->except('subscriptions_page'))->links('pagination::bootstrap-5') }}</div>
</div><div id="billing-history" class="tab-pane fade {{ $historyTab ? 'show active' : '' }}" role="tabpanel">
<div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Shop</th><th>Plan</th><th>Cycle</th><th>Amount INR</th><th>Status</th><th>Ends</th><th>Payment reference</th><th>Receipt</th></tr></thead><tbody>@foreach($subscriptions as $sub)<tr><td>{{ $sub->shop_id }}</td><td>{{ $sub->plan_name }}</td><td>{{ $sub->cycle }}</td><td>{{ number_format($sub->amount_paise/100,2) }}</td><td>{{ $sub->status === 'active' && $sub->ends_at && \Illuminate\Support\Carbon::parse($sub->ends_at)->isPast() ? 'expired' : $sub->status }} @if(!$admin && $sub->status==='pending')<form method="POST" action="{{ route('vendor.billing.pay',$sub->id) }}">@csrf<button class="btn btn-primary">Pay / retry</button></form>@endif</td><td>{{ $sub->ends_at }}</td><td>{{ $sub->payment_reference ?? '—' }}</td><td>@if($sub->payment_reference && $sub->starts_at && $sub->ends_at)<a class="btn btn-sm btn-outline-primary" href="{{ route($admin?'admin.billing.receipt':'vendor.billing.receipt',$sub->id) }}">PDF receipt</a>@endif</td></tr>@endforeach</tbody></table></div><div class="d-flex justify-content-end mt-3">{{ $subscriptions->appends(request()->query())->links('pagination::bootstrap-5') }}</div>
</div></div>
</div></div></div></div>
@endsection
