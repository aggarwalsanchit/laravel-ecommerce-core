@extends('management.layouts.app')
@section('title','Seller Finance')
@section('content')
<div class="page-content"><div class="page-container">
@php $money = fn($paise) => '₹'.number_format($paise / 100, 2); @endphp
<div class="page-title-head d-flex align-items-center mb-3"><div><h4 class="fs-18 text-uppercase fw-bold mb-0">{{ $panel === 'admin' ? 'Seller Settlements' : 'Earnings & Settlements' }}</h4><p class="text-muted mb-0">Centralized customer payments and order-wise seller earnings.</p></div></div>
@if($panel==='admin')<div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('admin.finance.tax-readiness') }}">GST readiness</a></div>@endif
<div class="mb-3"><a class="btn btn-primary" href="{{ route($panel.'.finance.statement') }}"><i class="ti ti-download me-1"></i> Download earnings statement (CSV)</a></div>
<form class="d-flex flex-wrap gap-2 align-items-end mb-3" method="GET" action="{{ route($panel.'.finance.pdf') }}"><div><label class="form-label">Orders placed from</label><input class="form-control" type="date" name="from" value="{{ now()->subDays(29)->toDateString() }}" required></div><div><label class="form-label">Through</label><input class="form-control" type="date" name="to" value="{{ now()->toDateString() }}" required></div><button class="btn btn-outline-primary"><i class="ti ti-file-type-pdf"></i> Download PDF statement</button><small class="text-muted">Up to 500 orders; use CSV for larger reports.</small></form>
<div class="alert alert-info"><i class="ti ti-info-circle me-1"></i> Settlement eligibility begins {{ config('settlements.eligibility_days') }} days after delivery. These are accounting estimates, not withdrawable bank balances. Gateway fees, statutory deductions and refund adjustments require reconciliation. Live transfers are not enabled.</div>
<div class="row g-3 mb-3">
@foreach(['paid'=>'Gross payments recorded','commission'=>'Commission on fully paid orders','earnings'=>'Seller allocation on fully paid orders','pending'=>'Pending eligibility','eligible'=>'Eligible for settlement review','route_processed'=>'Processed Route test allocations','simulated'=>'Test settlements (all records)','review'=>'Orders requiring review'] as $key=>$label)
<div class="col-xl-4 col-md-6"><div class="card h-100"><div class="card-body"><p class="text-muted mb-2">{{ $label }}</p><h4 class="mb-0 {{ $key==='review' ? 'text-warning' : 'text-primary' }}">{{ $key==='review' ? $totals[$key] : $money($totals[$key]) }}</h4></div></div></div>
@endforeach
</div>
<div class="card"><div class="card-header"><h5 class="card-title mb-0">Order-wise earnings</h5></div><div class="card-body"><form method="GET" class="row g-2"><div class="col-md-6"><input class="form-control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Search order or shop" aria-label="Search orders"></div><div class="col-auto"><button class="btn btn-primary">Search</button> <a class="btn btn-light" href="{{ route($panel.'.finance.index') }}">Reset</a></div></form></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="bg-dark-subtle"><tr><th>Sr.</th><th>Order / shop</th><th>Billing</th><th>Gross / paid / refunded</th><th>Commission</th><th>Seller allocation</th><th>Eligibility</th><th>Settlement test</th></tr></thead><tbody>
@forelse($rows as $row)
@php $state = $ledger->state($row); @endphp
<tr><td>{{ $rows->firstItem()+$loop->index }}</td><td><div class="fw-semibold text-break">@if(auth($panel)->user()->can($panel==='admin'?'view_all_orders':'view_orders'))<a href="{{ route($panel.'.orders.show',$row->order_number) }}">{{ $row->order_number }}</a>@else{{ $row->order_number }}@endif</div><small class="text-muted">{{ $row->shop_name }}</small></td><td>{{ ucfirst($row->billing_model) }}</td><td><div>{{ $row->currency }} {{ number_format((float)$row->grand_total,2) }}</div><small class="text-success">Paid {{ number_format((float)$row->paid_amount,2) }}</small><br><small class="text-danger">Refund {{ number_format((float)$row->refunded_amount,2) }}</small></td><td>{{ $money($row->commission_paise) }}</td><td>{{ $money($row->seller_paise) }}</td><td><span class="badge {{ $state==='Eligible for review'?'bg-success-subtle text-success':'bg-warning-subtle text-warning' }}">{{ $state }}</span><br><small>{{ $ledger->eligibleAt($row)?->format('d M Y H:i') ?? 'Not delivered' }}</small></td><td>
@if($row->route_reference)
<span class="badge bg-info-subtle text-info">Route TEST: {{ $row->route_status }}</span><div class="small text-break">{{ $row->route_transfer_id ?: $row->route_reference }}</div><small>Settlement: {{ $row->route_settlement_status ?: 'Unknown' }}</small><div class="small">{{ $row->route_settlement_id }}</div>
@elseif($row->simulation_reference)
<span class="badge bg-info-subtle text-info">Simulated only</span><div class="small text-break">{{ $row->simulation_reference }}</div><small>{{ $row->simulated_at }}</small>
@elseif($panel==='admin' && $state==='Eligible for review' && app(\App\Services\RouteTestTransfers::class)->enabled())
<form method="POST" action="{{ route('admin.finance.route-test',$row->order_number) }}" class="d-flex flex-column gap-1">@csrf<label class="small" for="route-pass-{{ $row->order_id }}">Confirm password for test transfer</label><input class="form-control form-control-sm" id="route-pass-{{ $row->order_id }}" type="password" name="password" required autocomplete="current-password"><button class="btn btn-sm btn-primary">Submit Route TEST</button><small>Requires mapped test account. Held at provider; no real bank transfer.</small></form>
@elseif($panel==='admin' && $ledger->simulationEnabled() && $state==='Eligible for review')
<button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#settle-{{ $row->order_id }}">Simulate</button>
@else
<span class="text-muted">No transfer</span>
@endif
</td></tr>
@empty<tr><td colspan="8" class="text-center text-muted py-4 table-empty">No seller orders found.</td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $rows->links('pagination::bootstrap-5') }}</div></div>
@if($panel==='admin' && $ledger->simulationEnabled())
@foreach($rows as $row)
@if(!$row->simulation_reference && !$row->route_reference && $ledger->state($row)==='Eligible for review')
<div class="modal fade" id="settle-{{ $row->order_id }}" tabindex="-1" aria-labelledby="settle-label-{{ $row->order_id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.finance.simulate',$row->order_number) }}">@csrf<div class="modal-header"><h5 class="modal-title" id="settle-label-{{ $row->order_id }}">Record test settlement</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><p>No bank transfer will occur. Test allocation: <strong>{{ $money($row->seller_paise) }}</strong>.</p><label class="form-label" for="settle-pass-{{ $row->order_id }}">Confirm administrator password</label><input class="form-control" type="password" id="settle-pass-{{ $row->order_id }}" name="password" required autocomplete="current-password"></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Record simulation</button></div></form></div></div></div>
@endif
@endforeach
@endif
</div></div>
@endsection
