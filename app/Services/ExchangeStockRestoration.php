<?php
namespace App\Services;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class ExchangeStockRestoration {
 public function restore(Order $order, object $exchange): void {
  if(DB::transactionLevel()<1) throw new \LogicException('Transaction required');
  $fail=fn()=>throw ValidationException::withMessages(['exchange'=>'Original inventory cannot be restored safely.']);
  if($exchange->status!=='inspected' || $exchange->inspection_condition!=='resalable' || $exchange->stock_restored_at || $order->status!=='delivered' || $order->payment_status!=='paid' || (float)$order->refunded_amount>0) $fail();
  $item=$order->items()->findOrFail($exchange->order_item_id);
  if((int)$item->quantity!==(int)$exchange->quantity || $item->quantity_refunded || !isset($item->options['tracked'])) $fail();
  if($item->options['tracked']) {
   $variant=$item->options['variant_id']??null;
   $product=DB::table('products')->where('id',$item->product_id)->where('shop_id',$order->shop_id)->lockForUpdate()->first();
   if(!$product) $fail();
   $moves=DB::table('checkout_inventory_movements')->where('order_id',$order->id)->where('shop_id',$order->shop_id)->where('product_id',$item->product_id)->where('variant_id',$variant)->lockForUpdate()->get();
   $qty=(int)$item->quantity;
   if(-$moves->sum('quantity_delta')<$qty) $fail();
   $query=$variant?DB::table('product_variants')->where('id',$variant)->where('product_id',$item->product_id):DB::table('products')->where('id',$item->product_id);
   $stock=$query->lockForUpdate()->first(); if(!$stock) $fail();
   $before=(int)$stock->stock_quantity; $after=$before+$qty;
   if($before<0 || $after>2147483647) $fail();
   $query->update(['stock_quantity'=>$after,'stock_status'=>$stock->stock_status==='outofstock'?'instock':$stock->stock_status,'updated_at'=>now()]);
   DB::table('checkout_inventory_movements')->insert(['shop_id'=>$order->shop_id,'product_id'=>$item->product_id,'variant_id'=>$variant,'order_id'=>$order->id,'quantity_delta'=>$qty,'stock_before'=>$before,'stock_after'=>$after,'created_at'=>now()]);
  }
  DB::table('exchange_requests')->where('id',$exchange->id)->update(['stock_restored_at'=>now(),'updated_at'=>now()]);
 }
}
