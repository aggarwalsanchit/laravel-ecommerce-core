<?php
namespace App\Services;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class OrderWorkflow {
 public const NEXT=['pending'=>'confirmed','confirmed'=>'processing','processing'=>'packed','packed'=>'shipped','shipped'=>'out_for_delivery','out_for_delivery'=>'delivered'];
 public static function onlineFulfillmentAllowed(string $paymentStatus): bool { return $paymentStatus === 'paid'; }
 public function advance(Order $order,string $status,string $actor,?int $admin):void{DB::transaction(function()use($order,$status,$actor,$admin){$o=Order::lockForUpdate()->findOrFail($order->id);$from=$o->status;if($o->payments()->whereIn('checkout_attempt_id',DB::table('checkout_payment_attempts')->where('financial_review',true)->select('id'))->exists())throw ValidationException::withMessages(['status'=>'Payment requires financial review before fulfillment.']);if($o->payments()->where('payment_method','razorpay')->exists() && !self::onlineFulfillmentAllowed($o->payment_status))throw ValidationException::withMessages(['status'=>'Online payment must be fully paid before fulfillment. Refunded orders require manual resolution; item-level refund fulfillment is not supported.']);if((self::NEXT[$from]??null)!==$status)throw ValidationException::withMessages(['status'=>'Invalid status transition.']);$data=['status'=>$status];if(in_array($status,['confirmed','shipped','delivered']))$data[$status.'_at']=now();if($status==='delivered')$data['fulfillment_status']='fulfilled';$o->update($data);if(in_array($status,['processing','shipped','delivered']))$o->items()->update(['item_status'=>$status]);$o->statusHistory()->create(['field'=>'status','from'=>$from,'to'=>$status,'changed_by'=>$admin,'changed_by_type'=>$actor]);});}
}
