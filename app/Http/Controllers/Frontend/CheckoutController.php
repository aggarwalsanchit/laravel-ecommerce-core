<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function index()
    {
        return redirect()->route('frontend.cart.index')->with('error', 'Checkout is temporarily unavailable.');
    }

    public function store(Request $request)
    {
        abort(503, 'Checkout is temporarily unavailable.');
    }
}
