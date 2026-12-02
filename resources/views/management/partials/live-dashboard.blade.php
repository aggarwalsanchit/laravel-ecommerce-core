@php
    $cards = [];
    if($stats['orders_allowed']) {
        $cards[] = ['All orders', number_format($stats['orders']), 'ti-shopping-cart','primary'];
        $cards[] = ['Purchase orders', number_format($stats['purchase_orders']), 'ti-basket','primary'];
        $cards[] = ['Total payments received (gross)', '₹'.number_format($stats['gross_received'],2), 'ti-cash','success'];
        $cards[] = ['Net recorded payments', '₹'.number_format($stats['paid_net'],2), 'ti-currency-rupee','success'];
        $cards[] = ['Delivered orders', number_format($stats['statuses']['delivered'] ?? 0), 'ti-truck-delivery','success'];
        $cards[] = ['Pending orders', number_format($stats['statuses']['pending'] ?? 0), 'ti-clock','warning'];
        $cards[] = ['Orders without customer account', number_format($stats['guest_orders']), 'ti-user','primary'];
        $cards[] = ['Ordering customers', number_format($stats['ordering_customers']), 'ti-users','primary'];
        $cards[] = ['Replacement orders', number_format($stats['exchange_orders']), 'ti-repeat','primary'];
    }
    if($stats['products_allowed']) {
        $cards[] = ['Total products', number_format($stats['products']), 'ti-package','primary'];
        $cards[] = ['Active approved products', number_format($stats['active_products']), 'ti-circle-check','success'];
        $cards[] = ['Pending product approval', number_format($stats['pending_products']), 'ti-clock','warning'];
        $cards[] = ['Low stock (product level)', number_format($stats['low_stock']), 'ti-alert-triangle','danger'];
    }
    if($stats['shops_allowed']) {
        $cards[] = ['Total shops', number_format($stats['shops']), 'ti-building-store','primary'];
        $cards[] = ['Verified shops', number_format($stats['verified_shops']), 'ti-circle-check','success'];
        $cards[] = ['Pending shops', number_format($stats['pending_shops']), 'ti-clock','warning'];
        $cards[] = ['Vendor accounts', number_format($stats['vendors']), 'ti-users','primary'];
    }
    if($stats['customers_allowed']) {
        $cards[] = ['Registered customers', number_format($stats['customers']), 'ti-users','primary'];
        $cards[] = ['New customers (30 days)', number_format($stats['new_customers']), 'ti-user-plus','success'];
    }
@endphp
<div class="row g-3 mb-3">
    @forelse($cards as [$label,$value,$icon,$color])
    <div class="col-sm-6 col-xl-3"><div class="card h-100 mb-0"><div class="card-body d-flex align-items-center justify-content-between gap-2">
        <div><p class="text-muted mb-1">{{ $label }}</p><h3 class="mb-0 text-break">{{ $value }}</h3></div>
        <span class="text-{{ $color }} fs-32"><i class="ti {{ $icon }}" aria-hidden="true"></i></span>
    </div></div></div>
    @empty <div class="col-12"><div class="card card-body">No operational metrics are available for your permissions.</div></div> @endforelse
</div>
@if($stats['orders_allowed'])
<div class="row g-3 mb-3">
    <div class="col-xl-6">@include('management.partials.dashboard-chart',['chartTitle'=>'Order activity','chartSubtitle'=>'Orders created in the last 30 days (including replacements).','values'=>$stats['days'],'money'=>false])</div>
    <div class="col-xl-6">@include('management.partials.dashboard-chart',['chartTitle'=>'Payments received','chartSubtitle'=>'Gross INR receipts by payment date, before refunds.','values'=>$stats['receipt_days'],'money'=>true])</div>
</div>
<div class="row g-3 mb-3">
    @foreach(['statuses'=>'Order status','payment_statuses'=>'Payment status'] as $key=>$title)
    <div class="col-xl-6"><div class="card h-100 mb-0"><div class="card-body"><h4 class="card-title mb-3">{{ $title }}</h4>
        @forelse($stats[$key] as $status=>$count)
            <div class="d-flex justify-content-between"><span>{{ ucfirst(str_replace('_',' ',$status)) }}</span><strong>{{ number_format($count) }}</strong></div>
            <div class="progress mb-3" role="progressbar" aria-label="{{ $status }}" aria-valuenow="{{ $count }}" aria-valuemin="0" aria-valuemax="{{ max(1,$stats['orders']) }}"><div class="progress-bar" style="width:{{ 100*$count/max(1,$stats['orders']) }}%"></div></div>
        @empty <p class="text-muted">No orders yet.</p> @endforelse
        @if($key==='payment_statuses')<p class="text-muted mb-0">Net exchange payments included in total: ₹{{ number_format($stats['exchange_paid_net'],2) }}. These figures are not profit or withdrawable balances.</p>@endif
    </div></div></div>
    @endforeach
</div>
<div class="card"><div class="card-header d-flex align-items-center justify-content-between"><h4 class="card-title mb-0">Recent Orders</h4><a class="btn btn-sm btn-primary" href="{{ route($dashboardPanel==='admin'?'admin.orders.index':'vendor.orders') }}">View all orders <i class="ti ti-arrow-right"></i></a></div>
    <div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Sr. No.</th><th>Order</th>@if($dashboardPanel==='admin')<th>Shop</th>@endif<th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Action</th></tr></thead><tbody>
    @forelse($stats['recent_orders'] as $order)<tr><td>{{ $loop->iteration }}</td><td><a href="{{ route($dashboardPanel==='admin'?'admin.orders.show':'vendor.orders.show',$order) }}">{{ $order->order_number }}</a></td>@if($dashboardPanel==='admin')<td>{{ $order->shop?->shop_name ?? '—' }}</td>@endif<td>{{ $order->customer_name }} @if(!$order->user_id)<span class="badge bg-secondary-subtle text-secondary">No account</span>@endif</td><td>{{ $order->items_count }}</td><td>{{ $order->currency }} {{ number_format($order->grand_total,2) }}</td><td><span class="badge bg-{{ $order->payment_status==='paid'?'success':($order->payment_status==='failed'?'danger':'warning') }}-subtle text-{{ $order->payment_status==='paid'?'success':($order->payment_status==='failed'?'danger':'warning') }}">{{ ucfirst(str_replace('_',' ',$order->payment_status)) }}</span></td><td>{{ ucfirst(str_replace('_',' ',$order->status)) }}</td><td>{{ $order->created_at?->format('d M Y') }}</td><td><a class="btn btn-sm btn-light" href="{{ route($dashboardPanel==='admin'?'admin.orders.show':'vendor.orders.show',$order) }}"><i class="ti ti-eye"></i> View</a></td></tr>
    @empty<tr><td colspan="{{ $dashboardPanel==='admin'?10:9 }}" class="text-center text-muted py-4 table-empty">No orders placed yet.</td></tr>@endforelse
    </tbody></table></div>
</div>
@endif
@if($stats['products_allowed'])
<div class="row g-3 mb-3">
    <div class="{{ isset($stats['top_products'])?'col-xl-7':'col-12' }}"><div class="card h-100 mb-0"><div class="card-header d-flex justify-content-between align-items-center"><h4 class="card-title mb-0">Recent Products</h4><a class="btn btn-sm btn-primary" href="{{ route($dashboardPanel.'.products.index') }}">View products</a></div>
        <div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Product</th><th>SKU</th><th>Price</th><th>Stock</th><th>Approval</th></tr></thead><tbody>
        @forelse($stats['recent_products'] as $product)<tr><td>{{ $product->name }}</td><td>{{ $product->sku }}</td><td>₹{{ number_format($product->price,2) }}</td><td>{{ $product->stock_quantity }}</td><td>{{ ucfirst($product->approval_status) }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-4 table-empty">No products yet.</td></tr>@endforelse
        </tbody></table></div></div></div>
    @if(isset($stats['top_products']))<div class="col-xl-5"><div class="card h-100 mb-0"><div class="card-header"><h4 class="card-title mb-0">Top Fulfilled Products</h4></div><div class="card-body"><p class="text-muted">Units less recorded returned quantities in paid delivered purchase orders. Replacement orders excluded.</p>
        @php $topPeak=max(1,(int)$stats['top_products']->max('units')); @endphp
        @forelse($stats['top_products'] as $product)<div class="d-flex justify-content-between gap-2"><span class="text-break">{{ $product->product_name }}</span><strong>{{ number_format($product->units) }}</strong></div><div class="progress mb-3" role="progressbar" aria-label="{{ $product->product_name }}" aria-valuenow="{{ $product->units }}" aria-valuemin="0" aria-valuemax="{{ $topPeak }}"><div class="progress-bar bg-success" style="width:{{ 100*$product->units/$topPeak }}%"></div></div>@empty<p class="text-muted">No eligible delivered sales yet.</p>@endforelse
    </div></div></div>@endif
</div>
@endif
@if($stats['shops_allowed'] || $stats['customers_allowed'])
<div class="card"><div class="card-body d-flex align-items-center flex-wrap gap-2"><h4 class="card-title mb-0 me-auto">Marketplace Management</h4>@if($stats['shops_allowed'])<a href="{{ route('admin.vendors.index') }}" class="btn btn-outline-primary"><i class="ti ti-building-store"></i> Shops &amp; Vendors</a>@endif @if($stats['customers_allowed'])<a href="{{ route('admin.customers.index') }}" class="btn btn-outline-primary"><i class="ti ti-users"></i> Customers</a>@endif</div></div>
@endif

@if($stats['shops_allowed'] || $stats['customers_allowed'])
<div class="row g-3 mb-3">
    @if($stats['shops_allowed'])
    <div class="{{ $stats['customers_allowed']?'col-xl-6':'col-12' }}"><div class="card h-100 mb-0"><div class="card-header d-flex justify-content-between align-items-center"><h4 class="card-title mb-0">Recently Registered Shops</h4><a class="btn btn-sm btn-primary" href="{{ route('admin.vendors.index') }}">View shops</a></div>
        <div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>Shop</th><th>Type</th><th>Status</th><th>Joined</th></tr></thead><tbody>@forelse($stats['recent_shops'] as $shop)<tr><td><a href="{{ route('admin.vendors.show',$shop->id) }}">{{ $shop->shop_name }}</a></td><td>{{ ucfirst(str_replace('_',' ',$shop->vendor_type)) }}</td><td>{{ ucfirst($shop->account_status) }}</td><td>{{ $shop->created_at?->format('d M Y') }}</td></tr>@empty<tr><td colspan="4" class="text-muted text-center py-4 table-empty">No shops registered.</td></tr>@endforelse</tbody></table></div>
    </div></div>
    @endif
    @if($stats['customers_allowed'])
    <div class="{{ $stats['shops_allowed']?'col-xl-6':'col-12' }}"><div class="card h-100 mb-0"><div class="card-header d-flex justify-content-between align-items-center"><h4 class="card-title mb-0">Recently Registered Customers</h4><a class="btn btn-sm btn-primary" href="{{ route('admin.customers.index') }}">View customers</a></div>
        <div class="table-responsive"><table class="table table-hover text-nowrap mb-0"><thead class="bg-dark-subtle"><tr><th>ID</th><th>Name</th><th>Status</th><th>Joined</th></tr></thead><tbody>@forelse($stats['recent_customers'] as $customer)<tr><td>{{ $customer->id }}</td><td>{{ $customer->name }}</td><td>{{ $customer->is_active?'Active':'Inactive' }}</td><td>{{ $customer->created_at?->format('d M Y') }}</td></tr>@empty<tr><td colspan="4" class="text-muted text-center py-4 table-empty">No customers registered.</td></tr>@endforelse</tbody></table></div>
    </div></div>
    @endif
</div>
@endif
