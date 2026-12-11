<?php
// app/Http/Controllers/Vendor/VendorDashboardController.php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Order;
use App\Models\Vendor;
use App\Models\Vendor\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VendorDashboardController extends Controller
{
    public static function middleware(): array
    {
        return [
            'vendor.auth',
        ];
    }

    public function index()
    {
        $vendor = Auth::guard('vendor')->user();

        abort_unless($vendor?->can('view_dashboard'), 403);
        $profileCompletion = max(0, min(100, (int) ($vendor->shop?->profile_completed ?? 0)));
        $stats = $vendor->shop?->isVerified() && $vendor->shop_id
            ? app(\App\Services\DashboardMetrics::class)->get((int) $vendor->shop_id,
                ordersAllowed: $vendor->can('view_orders'), productsAllowed: $vendor->can('view_products')) : null;
        $reviewDocuments = $vendor->is_owner && $vendor->shop ? $vendor->shop->documents()->get() : collect();
        return view('marketplace.pages.dashboard', compact('vendor','profileCompletion','stats','reviewDocuments'));
    }

    public function salesReport(Request $request)
    {
        $vendor = Auth::guard('vendor')->user();
        abort_unless($vendor?->shop?->isVerified() && $vendor->can('view_reports'), 403);
        $dates = $request->validate(['from_date'=>'nullable|date_format:Y-m-d','to_date'=>'nullable|date_format:Y-m-d|after_or_equal:from_date']);
        $query = Order::where('shop_id', $vendor->shop_id);
        if (!empty($dates['from_date'])) $query->where('created_at','>=',$dates['from_date'].' 00:00:00');
        if (!empty($dates['to_date'])) $query->where('created_at','<',\Illuminate\Support\Carbon::parse($dates['to_date'])->addDay()->startOfDay());
        $orders = $query->latest()->paginate(20)->withQueryString();
        return view('management.pages.shop-sales-report', compact('orders'));
    }
    public function payouts()
    {
        $vendor = Auth::guard('vendor')->user();
        abort_unless($vendor?->shop?->isVerified() && $vendor->shop->isThirdParty() && $vendor->can('view_withdrawals'),403);
        return redirect()->route('vendor.finance.index');
    }
}
