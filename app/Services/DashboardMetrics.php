<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;

class DashboardMetrics
{
    /** Scope is supplied only by the authenticated controller, never by request data. */
    public function get(?int $shopId = null, bool $ordersAllowed = true, bool $productsAllowed = true, bool $shopsAllowed = false, bool $customersAllowed = false): array
    {
        $stats = ['orders_allowed' => $ordersAllowed, 'products_allowed' => $productsAllowed, 'shops_allowed' => $shopId === null && $shopsAllowed, 'customers_allowed' => $shopId === null && $customersAllowed];
        if ($stats['shops_allowed']) {
            $shopCounts = Shop::selectRaw('account_status, COUNT(*) as total')->groupBy('account_status')->pluck('total','account_status');
            $stats['shops'] = (int)$shopCounts->sum();
            $stats['verified_shops'] = (int)($shopCounts['verified'] ?? 0);
            $stats['pending_shops'] = (int)($shopCounts['pending'] ?? 0);
            $stats['vendors'] = Vendor::count();
            $stats['recent_shops'] = Shop::select('id', 'shop_name', 'vendor_type', 'account_status', 'created_at')->latest('id')->limit(6)->get();
        }
        if ($stats['customers_allowed']) {
            $stats['customers'] = User::count();
            $stats['new_customers'] = User::where('created_at', '>=', now()->subDays(29)->startOfDay())->count();
            $stats['recent_customers'] = User::select('id', 'name', 'is_active', 'created_at')->latest('id')->limit(6)->get();
        }
        if ($productsAllowed) {
            $products = Product::query()->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId));
            $counts = (clone $products)->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 1 AND approval_status = 'approved' THEN 1 ELSE 0 END) as active_total, SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) as pending_total, SUM(CASE WHEN track_stock = 1 AND stock_quantity <= low_stock_threshold THEN 1 ELSE 0 END) as low_total")->first();
            $stats['products'] = (int)$counts->total;
            $stats['active_products'] = (int)$counts->active_total;
            $stats['pending_products'] = (int)$counts->pending_total;
            $stats['low_stock'] = (int)$counts->low_total;
            $stats['recent_products'] = (clone $products)->select('id', 'name', 'sku', 'price', 'stock_quantity', 'stock_status', 'approval_status', 'status')->latest('id')->limit(6)->get();
        }
        if (!$ordersAllowed) return $stats;

        $q = Order::query()->when($shopId !== null, fn ($q) => $q->where('shop_id', $shopId));
        $paid = (clone $q)->where('currency', 'INR')->whereIn('payment_status', ['paid', 'partially_refunded', 'refunded']);
        $purchase = (clone $q)->where(fn ($b) => $b->whereNull('source')->orWhere('source', '!=', 'exchange'));
        $exchange = (clone $q)->where('source', 'exchange');
        $start = now()->subDays(29)->startOfDay();
        $end = now()->addDay()->startOfDay();
        $days = $netDays = [];
        for ($i = 0; $i < 30; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $days[$date] = 0;
            $netDays[$date] = 0;
        }
        $counts = (clone $q)->where('created_at', '>=', $start)->where('created_at', '<', $end)->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        foreach ($counts as $day => $count) if (array_key_exists($day, $days)) $days[$day] = (int) $count;
        $net = (clone $paid)->where('created_at', '>=', $start)->where('created_at', '<', $end)->selectRaw('DATE(created_at) as day, COALESCE(SUM(paid_amount - refunded_amount),0) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        foreach ($net as $day => $amount) if (array_key_exists($day, $netDays)) $netDays[$day] = (float) $amount;
        $receipts=DB::table('order_payments as p')->join('orders as o','o.id','=','p.order_id')->whereNull('o.deleted_at')->where('p.currency','INR')->whereNotNull('p.paid_at')->whereIn('p.status',['completed','refunded','partially_refunded'])->when($shopId!==null,fn($b)=>$b->where('o.shop_id',$shopId));
        $receiptDays=array_fill_keys(array_keys($days),0);
        foreach((clone $receipts)->where('p.paid_at','>=',$start)->where('p.paid_at','<',$end)->selectRaw('DATE(p.paid_at) as day, SUM(p.amount) as total')->groupByRaw('DATE(p.paid_at)')->pluck('total','day') as $day=>$amount) if(isset($receiptDays[$day])) $receiptDays[$day]=(float)$amount;
        $stats += ['gross_received'=>(clone $receipts)->sum('p.amount'),'receipt_days'=>$receiptDays,
            'orders' => (clone $q)->count(),
            'purchase_orders' => (clone $purchase)->count(),
            'exchange_orders' => (clone $exchange)->count(),
            'paid_net' => (clone $paid)->selectRaw('COALESCE(SUM(paid_amount - refunded_amount),0) as total')->value('total'),
            'exchange_paid_net' => (clone $paid)->where('source', 'exchange')->selectRaw('COALESCE(SUM(paid_amount - refunded_amount),0) as total')->value('total'),
            'statuses' => (clone $q)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'payment_statuses' => (clone $q)->selectRaw('payment_status, COUNT(*) as total')->groupBy('payment_status')->pluck('total', 'payment_status'),
            'days' => $days, 'net_days' => $netDays,
            'guest_orders' => (clone $q)->whereNull('user_id')->count(),
            'ordering_customers' => (clone $purchase)->whereNotNull('user_id')->distinct()->count('user_id'),
            'recent_orders' => (clone $q)->with('shop:id,shop_name')->withCount('items')->latest('id')->limit(8)->get(),
        ];
        // Fulfilled ordinary orders only, excluding replacement credit and cancelled/unpaid sales.
        // Group by product and historical name so deleted/renamed products remain identifiable.
        if ($productsAllowed) {
            $stats['top_products'] = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
                ->when($shopId !== null, fn ($b) => $b->where('o.shop_id', $shopId))
                ->where(fn ($b) => $b->whereNull('o.source')->orWhere('o.source', '!=', 'exchange'))
                ->whereNull('o.deleted_at')->where('o.status', 'delivered')->whereIn('o.payment_status', ['paid', 'partially_refunded'])
                ->whereNotNull('i.product_id')
                ->selectRaw('i.product_id, i.product_name, SUM(CASE WHEN i.quantity > i.quantity_refunded THEN i.quantity - i.quantity_refunded ELSE 0 END) as units')
                ->groupBy('i.product_id', 'i.product_name')->havingRaw('SUM(CASE WHEN i.quantity > i.quantity_refunded THEN i.quantity - i.quantity_refunded ELSE 0 END) > 0')
                ->orderByDesc('units')->orderBy('i.product_id')->limit(6)->get();
        }
        return $stats;
    }
}
