<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;

class VendorOrderController extends Controller
{
    private function scope(Order $order): void
    {
        abort_unless((int) $order->shop_id === (int) auth('vendor')->user()->shop_id, 404);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending,confirmed,processing,packed,shipped,out_for_delivery,delivered,cancelled',
        ]);

        $query = Order::forShop(auth('vendor')->user()->shop_id)
            ->with([
                'shop:id,shop_name,shop_slug',
                'shipments:id,order_id,status,carrier,tracking_number,estimated_delivery_at',
                'payments:id,order_id,payment_method,status,amount,transaction_id,shared_gateway_payment_id,gateway_reference,paid_at',
            ])
            ->withCount('items');

        if (!empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($q) use ($term) {
                $q->where('order_number', 'like', '%' . $term . '%')
                    ->orWhere('customer_name', 'like', '%' . $term . '%')
                    ->orWhere('customer_email', 'like', '%' . $term . '%')
                    ->orWhere('customer_phone', 'like', '%' . $term . '%');
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return view('management.orders.index', [
            'orders' => $query->latest()->paginate(20)->withQueryString(),
            'panel' => 'vendor',
        ]);
    }

    public function show(Order $order)
    {
        $this->scope($order);

        return view('management.orders.show', [
            'order' => $order->load([
                'user:id,name,email',
                'shop:id,shop_name,shop_slug',
                'items.product:id,name,slug',
                'items.color:id,name,code',
                'items.size:id,name,code',
                'shippingAddress',
                'billingAddress',
                'statusHistory',
                'payments',
                'shipments',
            ]),
            'panel' => 'vendor',
        ]);
    }

    public function status(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $this->scope($order);

        $workflow->advance(
            $order,
            $request->validate(['status' => 'required|string'])['status'],
            'vendor',
            null
        );

        if ($request->expectsJson()) return response()->json(['success'=>true,'message'=>'Order status updated.']);
        return back();
    }

    public function cancel(Request $request, Order $order, \App\Services\OrderCancellation $service)
    {
        $this->scope($order);

        $data = $request->validate([
            'cancellation_reason' => 'required|string|max:500',
        ]);

        $service->cancel($order, $data['cancellation_reason'], 'vendor');

        return back()->with('success', 'Order cancelled. Any collected payment must be refunded separately.');
    }
}
