<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class InventoryMovementService {
 public function deduct($product,$variant,int $quantity,int $orderId): void {
  if(DB::transactionLevel() < 1 || $quantity < 1) throw new \LogicException('Inventory deduction requires a transaction and positive quantity.');
  $order = DB::table('orders')->where('id',$orderId)->lockForUpdate()->first();
  if (!$order || (int)$order->shop_id !== (int)$product->shop_id || $order->status !== 'pending') throw new \LogicException('Inventory deduction order mismatch.');
  $stock=$variant ? $product->variants()->lockForUpdate()->findOrFail($variant->id) : $product->newQuery()->lockForUpdate()->findOrFail($product->id);
  $before=(int)$stock->stock_quantity; $after=$before-$quantity;
  if($after<CheckoutReservations::held((int)$product->id,$variant?->id,true) || $stock->stock_status!=='instock') throw ValidationException::withMessages(['cart'=>'Insufficient stock.']);
  $stock->update(['stock_quantity'=>$after,'stock_status'=>$after?'instock':'outofstock']);
  DB::table('checkout_inventory_movements')->insert(['shop_id'=>$product->shop_id,'product_id'=>$product->id,'variant_id'=>$variant?->id,'order_id'=>$orderId,'quantity_delta'=>-$quantity,'stock_before'=>$before,'stock_after'=>$after,'created_at'=>now()]);
 }
}
