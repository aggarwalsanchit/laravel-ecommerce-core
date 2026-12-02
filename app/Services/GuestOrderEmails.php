<?php
namespace App\Services;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
class GuestOrderEmails {
 public const EVENTS = [
 'placed'=>['Order placed','Your order has been received.'],
 'paid'=>['Payment confirmed','Your order payment has been confirmed.'],
 'cancelled'=>['Order cancelled','Your order has been cancelled.'],
 'shipped'=>['Order shipped','Your order has been shipped.'],
 'confirmed'=>['Order confirmed','Your order has been confirmed.'],
 'processing'=>['Order processing','Your order is being processed.'],
 'packed'=>['Order packed','Your order is packed.'],
 'out_for_delivery'=>['Out for delivery','Your order is out for delivery.'],
 'returned'=>['Order returned','Your order has been returned.'],
 'refunded'=>['Order refunded','Your order has been refunded.'],
 'failed'=>['Order failed','Your order could not be completed.'],
 'payment_pending'=>['Payment pending','Your payment is pending.'],
 'payment_failed'=>['Payment failed','Your payment was unsuccessful.'],
 'payment_refunded'=>['Payment refunded','Your payment has been refunded.'],
 'payment_partially_refunded'=>['Payment partially refunded','A partial refund was recorded.'],
 'payment_partially_paid'=>['Payment partially paid','A partial payment was recorded.'],
 'delivered'=>['Order delivered','Your order has been marked delivered.'],
 ];
 public static function record(Order $order,string $title):void {
  if (!filter_var($order->customer_email,FILTER_VALIDATE_EMAIL)) return;
  $event=match($title){'Order placed'=>'placed','Payment status updated'=>$order->payment_status==='paid'?'paid':(isset(self::EVENTS['payment_'.$order->payment_status])?'payment_'.$order->payment_status:null),'Order status updated'=>isset(self::EVENTS[$order->status])?$order->status:null,default=>null};
  if (!$event) return;
  // Deterministic UUID-shaped primary key; duplicate events cannot create a second delivery.
  $hash=hash('sha256','guest-order-email:v1:'.$order->id.':'.$event);
  $id=substr($hash,0,8).'-'.substr($hash,8,4).'-5'.substr($hash,13,3).'-8'.substr($hash,17,3).'-'.substr($hash,20,12);
  DB::table('notification_email_deliveries')->upsert([['id'=>$id,'kind'=>'guest_order','payload'=>json_encode([(int)$order->id,$event,hash('sha256',(string)$order->customer_email)],JSON_THROW_ON_ERROR),'status'=>'pending','available_at'=>now(),'created_at'=>now(),'updated_at'=>now()]],['id'],['id']);
 }
}
