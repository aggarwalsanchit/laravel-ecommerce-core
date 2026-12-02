<?php
namespace App\Services;
use App\Models\{Order,OrderItem};
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class ExchangeEligibility {
 public function check(Order $order,OrderItem $item,Shop $shop,?int $ignoreRequest=null):int {
  $fail=fn()=>throw ValidationException::withMessages(['exchange'=>'This order item is not eligible for exchange.']);
  if($order->source==='exchange' || !$shop->exchanges_enabled || $shop->account_status!=='verified' || $order->status!=='delivered' || !$order->delivered_at || now()->greaterThan($order->delivered_at->copy()->addDays($shop->exchange_days)) || $order->payment_status!=='paid' || (float)$order->refunded_amount>0 || (float)$order->paid_amount<(float)$order->grand_total || $order->currency!=='INR' || $item->quantity_refunded>0 || !$item->product?->exchange_eligible || (int)$item->order_id!==(int)$order->id || DB::table('exchange_requests')->where('order_item_id',$item->id)->when($ignoreRequest!==null,fn($q)=>$q->where('id','!=',$ignoreRequest))->exists()) $fail();
  $subtotal=(int)round($order->subtotal*100);$discount=(int)round($order->discount_total*100);$line=(int)round($item->line_total*100);
  if($subtotal<=0 || $discount<0 || $discount>$subtotal || $line<=0 || $line>$subtotal || (float)$order->tax_total!==0.0) $fail();
  // Allocate order discount in stable item order, using cumulative rounding to conserve paise.
  $before=0; $found=false; $sum=0;
  foreach($order->items()->orderBy('id')->get() as $row){$amount=(int)round($row->line_total*100);if($amount<0)$fail();if($row->id===$item->id){$before=$sum;$found=true;}$sum+=$amount;}
  if(!$found || $sum!==$subtotal)$fail();
  return $line-((int)round($discount*(($before+$line)/$subtotal))-(int)round($discount*($before/$subtotal)));
 }
}
