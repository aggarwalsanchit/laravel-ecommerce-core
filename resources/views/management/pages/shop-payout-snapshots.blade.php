@extends('management.layouts.app')
@section('title','Order Billing Snapshots')
@section('content')
<div class="page-content"><div class="page-container">
@include('management.partials.page-heading', ['heading' => 'Order Billing Snapshots', 'description' => 'Review original order billing estimates.'])
<div class="card"><div class="card-body"><p>Original order estimates only. These are not wallet balances or amounts available for withdrawal. Refunds and settlements are not included.</p><div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Order</th><th>Payment</th><th>Order status</th><th>Seller estimate (INR)</th><th>Commission (INR)</th></tr></thead><tbody>@forelse($rows as $row)<tr><td>{{ $row->order_number }}</td><td>{{ $row->payment_status }}</td><td>{{ $row->status }}</td><td>{{ number_format($row->seller_paise/100,2) }}</td><td>{{ number_format($row->commission_paise/100,2) }}</td></tr>@empty<tr><td colspan="5">No billing snapshots.</td></tr>@endforelse</tbody></table></div>{{ $rows->links('pagination::bootstrap-5') }}</div>
</div></div></div>@endsection
