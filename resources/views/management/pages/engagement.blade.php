@extends('management.layouts.app')
@section('title','Engagement Analytics')
@section('content')
<div class="page-content"><div class="page-container">
<div class="page-title-head d-flex align-items-sm-center flex-sm-row flex-column gap-2">
    <div class="flex-grow-1"><h4 class="fs-18 text-uppercase fw-bold mb-0">Engagement Analytics</h4><p class="text-muted mb-0">Product interactions, orders, ratings and conversion journeys</p></div>
    <ol class="breadcrumb m-0 py-0"><li class="breadcrumb-item">Management</li><li class="breadcrumb-item active">Analytics</li></ol>
</div>
@php
$metricGroups=['product_click'=>'discovery','view'=>'discovery','variant_select'=>'selection','color_select'=>'selection','size_select'=>'selection','attribute_click'=>'selection','cart_add'=>'cart','cart_remove'=>'cart','cart_qty_increase'=>'cart','cart_qty_decrease'=>'cart','wishlist_add'=>'discovery','wishlist_remove'=>'discovery','share_attempt'=>'discovery','compare_add'=>'discovery','order_line'=>'orders','rating_submit'=>'reviews','rating_update'=>'reviews'];
$eventLabels=['product_click'=>'Product clicks','view'=>'Product page views','variant_select'=>'Variant changes','color_select'=>'Color changes','size_select'=>'Size changes','attribute_click'=>'Specification opens','cart_add'=>'Cart adds','cart_remove'=>'Cart removals','cart_qty_increase'=>'Quantity increases','cart_qty_decrease'=>'Quantity decreases','wishlist_add'=>'Wishlist adds','wishlist_remove'=>'Wishlist removals','share_attempt'=>'Share attempts','compare_add'=>'Comparison adds','order_line'=>'Placed order lines','rating_submit'=>'New reviews','rating_update'=>'Review edits'];
@endphp
<div class="card"><div class="card-body">
<form method="GET" class="row g-2 align-items-end"><label class="col-md-3 form-label">Days (including today)<input class="form-control" type="number" name="days" min="1" max="90" value="{{ $days }}"></label><label class="col-md-4 form-label">Dimension<select class="form-select" name="dimension">@foreach(['product','category','brand','variant','color','size','attribute','platform'] as $option)<option @selected($dimension===$option)>{{ $option }}</option>@endforeach</select></label>@if(!$vendor)<label class="col-md-3 form-label">Shop ID (optional)<input type="number" min="1" name="shop_id" class="form-control" value="{{ $shop }}" placeholder="All shops"></label>@endif<div class="col-auto mb-2"><button class="btn btn-primary">Apply filters</button></div></form>
@if($shopName)<p class="text-muted mt-2 mb-0">Shop: {{ $shopName }}</p>@endif
@if($pending)<div class="alert alert-warning mb-0 mt-2" role="status">{{ number_format($pending) }} events in this period are waiting for daily aggregation. Action totals and the journey funnel include them, but daily and dimension reports may lag. Run the scheduled analytics aggregation command.</div>@endif
</div></div>
<div class="row g-3 mb-3">
@foreach($eventLabels as $event=>$label)<div class="col-6 col-md-4 col-xl-3"><div class="card h-100 mb-0"><div class="card-body"><p class="text-muted mb-1">{{ $label }}</p><h3 class="mb-0">{{ number_format($totals->get($event,0)) }}</h3></div></div></div>@endforeach
</div>
<div class="row g-3 mb-3"><div class="col-lg-6"><div class="card h-100 mb-0"><div class="card-header"><h5 class="mb-0">Product conversion journeys</h5></div><div class="card-body">
@foreach(['view'=>'Viewed a product','cart'=>'Added that product after viewing','order'=>'Placed an order after adding'] as $stage=>$label)
@php $percent=$funnel['view']?100*$funnel[$stage]/$funnel['view']:0; @endphp
<div class="d-flex justify-content-between mt-3"><span>{{ $label }}</span><strong>{{ number_format($funnel[$stage]) }} ({{ number_format($percent,1) }}%)</strong></div><div class="progress mt-1" role="progressbar" aria-label="{{ $label }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-primary" style="width:{{ $percent }}%"></div></div>
@endforeach
<p class="text-muted mt-3 mb-0">One journey-product-shop combination per stage, in event order within the selected period. Historical events without a journey are excluded. Placed orders include COD; this is not paid conversion or unique-person tracking.</p>
</div></div></div><div class="col-lg-6"><div class="card h-100 mb-0"><div class="card-header"><h5 class="mb-0">Current approved rating distribution</h5></div><div class="card-body">
<h3>{{ $reviewStats['average']===null?'—':number_format($reviewStats['average'],2) }} / 5</h3>
@for($star=5;$star>=1;$star--)
@php $n=(int)$ratingDistribution->get($star,0); @endphp
@php $percent=$ratingDistribution->sum()?100*$n/$ratingDistribution->sum():0; @endphp
<div class="d-flex justify-content-between mt-2"><span>{{ $star }} stars</span><span>{{ $n }}</span></div><div class="progress mt-1"><div class="progress-bar bg-primary" style="width:{{ $percent }}%"></div></div>
@endfor
<p class="text-muted mt-3 mb-0">Approved: {{ $reviewStats['approved'] }} · Hidden: {{ $reviewStats['hidden'] }} · Wishlist saves: {{ $saved }} · Unanswered questions: {{ $questionStats['unanswered'] }}. Current totals, independent of the date filter.</p>
</div></div></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Daily engagement trend</h5></div><div class="card-body">
@php $chartEvents=['view'=>'primary','cart_add'=>'warning','order_line'=>'success']; @endphp
@php $chartPeak=max(1,(int)$trends->flatten(1)->whereIn('event',array_keys($chartEvents))->max('total')); @endphp
<div class="d-flex gap-3 flex-wrap mb-3">@foreach($chartEvents as $event=>$color)<span><span class="badge bg-{{ $color }}">&nbsp;</span> {{ $eventLabels[$event] }}</span>@endforeach</div>
<div class="overflow-auto"><div class="d-flex align-items-end gap-2" style="min-width:max-content;height:190px">
@foreach($trends->take(-30) as $date=>$events)<div class="text-center" style="width:46px"><div class="d-flex justify-content-center align-items-end gap-1" style="height:150px">@foreach($chartEvents as $event=>$color)@php $n=(int)($events->firstWhere('event',$event)?->total??0); @endphp<div class="bg-{{ $color }} rounded-top" title="{{ $date }} — {{ $eventLabels[$event] }}: {{ $n }}" style="width:10px;height:{{ $n ? max(2,140*$n/$chartPeak):0 }}px"></div>@endforeach</div><small>{{ \Illuminate\Support\Carbon::parse($date)->format('d M') }}</small></div>@endforeach
</div></div><p class="text-muted mb-0 mt-2">Latest 30 active days in the selected period; exact figures are in the table below.</p></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Daily activity</h5></div><div class="card-body table-responsive"><table class="table table-hover text-nowrap align-middle mb-0"><thead class="bg-dark-subtle"><tr><th>Date</th>@foreach(['product_click','view','cart_add','order_line','rating_submit'] as $event)<th class="text-end">{{ $eventLabels[$event] }}</th>@endforeach</tr></thead><tbody>@forelse($trends as $date=>$events)<tr><td>{{ $date }}</td>@foreach(['product_click','view','cart_add','order_line','rating_submit'] as $event)<td class="text-end">{{ number_format($events->firstWhere('event',$event)?->total??0) }}</td>@endforeach</tr>@empty<tr><td colspan="6" class="text-center text-muted py-4 table-empty">No aggregated activity yet.</td></tr>@endforelse</tbody></table></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">{{ ucfirst($dimension) }} breakdown</h5></div><div class="card-body">
<p class="text-muted">Daily shop-scoped aggregates. Amounts are gross merchandise values of placed order lines before discounts, not collected or net revenue. Older events have no recorded quantities or amounts; partial totals are marked. Category and attribute dimensions can overlap.</p>
<div class="panel-metric-controls"><label class="form-label mb-0" for="engagement-metrics">Visible metrics</label><select class="form-select" id="engagement-metrics" data-metric-select="engagement-breakdown"><option value="all">All metrics</option><option value="discovery">Discovery &amp; interest</option><option value="selection">Variant &amp; specification</option><option value="cart">Cart activity</option><option value="orders">Orders &amp; amounts</option><option value="reviews">Reviews</option></select><small class="text-muted">Filters columns only; all counts remain available.</small></div>
<div class="table-responsive"><table id="engagement-breakdown" class="table table-hover text-nowrap align-middle mb-0"><thead class="bg-dark-subtle"><tr><th scope="col">Sr.</th><th scope="col">{{ ucfirst($dimension) }}</th>@foreach($eventLabels as $event=>$label)<th scope="col" data-metric-group="{{ $metricGroups[$event] }}" class="text-end">{{ $label }}</th>@endforeach<th scope="col" data-metric-group="cart" class="text-end">Units added</th><th scope="col" data-metric-group="cart" class="text-end">Units removed</th><th scope="col" data-metric-group="orders" class="text-end">Units ordered</th><th scope="col" data-metric-group="orders" class="text-end">Gross order lines</th><th scope="col" data-metric-group="reviews" class="text-end">Avg new review</th></tr></thead><tbody>
@forelse($keys as $key)
@php $counts=$rows[$key->dimension_key]; @endphp
@php $order=$counts->get('order_line'); @endphp
@php $rating=$counts->get('rating_submit'); @endphp
<tr><td>{{ $keys->firstItem()+$loop->index }}</td><td>{{ $key->label }}</td>@foreach($eventLabels as $event=>$label)<td data-metric-group="{{ $metricGroups[$event] }}" class="text-end">{{ number_format($counts->get($event)?->total??0) }}</td>@endforeach
@foreach([['cart_add','cart_qty_increase'],['cart_remove','cart_qty_decrease']] as $group)
@php $subset=$counts->only($group); @endphp
<td data-metric-group="cart" class="text-end">{{ $subset->sum('quantity_events')?number_format($subset->sum('quantity')):($subset->sum('total')?'—':'0') }}@if($subset->sum('quantity_events')&&$subset->sum('quantity_events')<$subset->sum('total')) <small>(partial)</small>@endif</td>
@endforeach
<td data-metric-group="orders" class="text-end">{{ !$order?'0':($order->quantity_events?number_format($order->quantity):'—') }}@if($order && $order->quantity_events && $order->quantity_events<$order->total) <small>(partial)</small>@endif</td><td data-metric-group="orders" class="text-end">{{ !$order?'₹0.00':($order->amount_events?'₹'.number_format($order->amount_paise/100,2):'—') }}@if($order && $order->amount_events && $order->amount_events<$order->total) <small>(partial)</small>@endif</td><td data-metric-group="reviews" class="text-end">{{ $rating && $rating->rating_events ? number_format($rating->rating_sum/$rating->rating_events,2).' / 5' : '—' }}</td></tr>
@empty<tr><td data-metric-empty colspan="{{ count($eventLabels)+7 }}" class="text-center text-muted py-4 table-empty">No aggregated engagement for this dimension.</td></tr>@endforelse</tbody></table></div>
<div class="mt-3">{{ $keys->links() }}</div></div></div>
<div class="card"><div class="card-header"><h5 class="mb-0">Most added to comparison</h5></div><div class="card-body table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Product</th><th>Comparison adds</th></tr></thead><tbody>@forelse($compared as $item)<tr><td>{{ $names[$item->product_id]??'Unavailable product' }}</td><td>{{ $item->total }}</td></tr>@empty<tr><td colspan="2" class="text-center text-muted table-empty">No comparison events yet.</td></tr>@endforelse</tbody></table><p class="text-muted mt-2 mb-0">Shares are attempts, not confirmed posts. Specification opens are not purchasable option selections.</p></div></div>
</div></div>
@endsection
