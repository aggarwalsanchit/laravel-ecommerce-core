<?php
namespace App\Services;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class OrderCancellation
{
    public function eligible(Order $order, bool $staff = false): bool
    {
        if ($order->source === 'exchange') return false;
        if (!in_array($order->status, $staff ? ['pending','confirmed','processing','packed'] : ['pending','confirmed','processing'], true) || $order->fulfillment_status !== 'unfulfilled' || $order->shipments()->exists()) return false;
        $payments = $order->payments()->get();
        if ($payments->count() !== 1) return false;
        $p = $payments->first();
        if($p->shared_gateway_payment_id) return false; // Shared payment cancellation/refund handling is Phase 2.
        if ($p->amount !== $order->grand_total) return false;
        if ($p->payment_method === 'cod') return $p->status === 'pending' && $order->payment_status === 'unpaid' && !$p->transaction_id && !$p->gateway_reference && (float)$order->paid_amount === 0.0;
        if ($p->payment_method !== 'razorpay') return false;
        if ($p->status === 'pending') return !$p->gatewayCreationUncertain() && $order->payment_status === 'pending' && !$p->gateway_reference && !$p->transaction_id && (float)$order->paid_amount === 0.0;
        return in_array($p->status,['completed','partially_refunded','refunded'],true) && in_array($order->payment_status,['paid','partially_refunded','refunded'],true) && $p->gateway_reference && $p->transaction_id && $order->paid_amount === $p->amount;
    }
    public function cancel(Order $order, string $reason, string $actor, ?int $admin = null): void
    {
        DB::transaction(function () use ($order,$reason,$actor,$admin) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = $order->payments()->lockForUpdate()->first();
            if (!$this->eligible($order, in_array($actor,['admin','vendor','system'],true))) throw ValidationException::withMessages(['cancellation_reason'=>'This order cannot be cancelled safely. Contact support for started online payments or shipped orders.']);
            $from = $order->status;
            $paymentFrom = $order->payment_status;
            $this->restore($order);
            $changes = ['status'=>'cancelled','cancelled_at'=>now(),'cancellation_reason'=>$reason];
            if ($payment->status === 'pending') {
                $payment->update(['status'=>'cancelled','failure_reason'=>'Order cancelled before collection']);
                if ($payment->payment_method === 'razorpay') $changes['payment_status']='failed';
            }
            $order->update($changes);
            $order->items()->update(['item_status'=>'cancelled']);
            $order->statusHistory()->create(['field'=>'status','from'=>$from,'to'=>'cancelled','changed_by_type'=>$actor,'changed_by'=>$admin,'note'=>$reason]);
            if ($paymentFrom !== $order->payment_status) $order->statusHistory()->create(['field'=>'payment_status','from'=>$paymentFrom,'to'=>$order->payment_status,'changed_by_type'=>$actor,'changed_by'=>$admin]);
        },3);
    }
    /** Only called by the exchange-specific expiry service with the order locked. */
    public function restoreExpiredExchange(Order $order): void
    {
        if (DB::transactionLevel() < 1 || $order->source !== 'exchange' || $order->status !== 'pending' || $order->fulfillment_status !== 'unfulfilled' || $order->shipments()->exists()) throw new \LogicException('Unsafe exchange stock recovery');
        $this->restore($order);
    }
    private function restore(Order $order): void
    {
            $items = $order->items()->get();
            $moves = DB::table('checkout_inventory_movements')->where('order_id',$order->id)->orderBy('product_id')->orderBy('variant_id')->lockForUpdate()->get();
            $expected = []; $actual = [];
            foreach ($items as $item) {
                if (!in_array($item->item_status, ['pending','processing'], true) || !isset($item->options['tracked'])) throw new \RuntimeException('Unexpected order item state');
                if ($item->options['tracked']) { $key = $item->product_id.':'.($item->options['variant_id'] ?? 0); $expected[$key] = ($expected[$key] ?? 0) + $item->quantity; }
            }
            foreach ($moves as $move) {
                if ($move->quantity_delta >= 0 || (int)$move->shop_id !== (int)$order->shop_id) throw new \RuntimeException('Unexpected inventory movement');
                $key = $move->product_id.':'.($move->variant_id ?? 0); $actual[$key] = ($actual[$key] ?? 0) - $move->quantity_delta;
            }
            ksort($expected); ksort($actual);
            if ($expected !== $actual || $items->isEmpty()) throw new \RuntimeException('Inventory ledger mismatch');
            foreach ($moves as $move) {
                $product = DB::table('products')->where('id',$move->product_id)->where('shop_id',$order->shop_id)->lockForUpdate()->first();
                if (!$product) throw new \RuntimeException('Product missing');
                $query = $move->variant_id ? DB::table('product_variants')->where('id',$move->variant_id)->where('product_id',$move->product_id) : DB::table('products')->where('id',$move->product_id);
                $stock = $query->lockForUpdate()->first();
                if (!$stock) throw new \RuntimeException('Stock record missing');
                $before = (int)$stock->stock_quantity; $after = $before - $move->quantity_delta;
                if ($before < 0 || $after > 2147483647) throw new \RuntimeException('Stock restoration exceeds valid range');
                $query->update(['stock_quantity'=>$after,'stock_status'=>$stock->stock_status === 'outofstock' && $before === 0 ? 'instock' : $stock->stock_status,'updated_at'=>now()]);
                DB::table('checkout_inventory_movements')->insert(['shop_id'=>$order->shop_id,'product_id'=>$move->product_id,'variant_id'=>$move->variant_id,'order_id'=>$order->id,'quantity_delta'=>-$move->quantity_delta,'stock_before'=>$before,'stock_after'=>$after,'created_at'=>now()]);
            }
            $redemption = DB::table('checkout_coupon_redemptions')->where('order_id',$order->id)->lockForUpdate()->first();
            if (($order->discount_id !== null) !== ($redemption !== null)) throw new \RuntimeException('Coupon ledger mismatch');
            if ($redemption) {
                if ((int)$redemption->discount_id !== (int)$order->discount_id) throw new \RuntimeException('Coupon ledger mismatch');
                $discount = DB::table('discounts')->where('id',$redemption->discount_id)->lockForUpdate()->first();
                if (!$discount || $discount->used_count < 1 || ($discount->shop_id !== null && (int)$discount->shop_id !== (int)$order->shop_id)) throw new \RuntimeException('Coupon ledger mismatch');
                DB::table('discounts')->where('id',$discount->id)->decrement('used_count');
                DB::table('checkout_coupon_redemptions')->where('id',$redemption->id)->delete();
            }
    }
}
