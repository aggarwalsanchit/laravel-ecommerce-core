<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetrics;

class DashboardController extends Controller
{
    public function showDashboard(DashboardMetrics $metrics)
    {
        $admin = auth('admin')->user();
        abort_unless($admin?->can('view_dashboard'), 403);
        return view('admin.pages.dashboard', ['stats' => $metrics->get(
            ordersAllowed: $admin->can('view_all_orders'),
            productsAllowed: $admin->can('view_all_products'),
            shopsAllowed: $admin->can('view_vendors'),
            customersAllowed: $admin->hasRole('super_admin'),
        )]);
    }
}
