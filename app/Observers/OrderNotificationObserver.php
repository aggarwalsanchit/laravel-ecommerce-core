<?php
namespace App\Observers;
use App\Models\{Order,User,Vendor};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class OrderNotificationObserver {
 public function created(Order $order): void {$this->record($order,'Order placed','Your order has been created.','New order received.');}
 public function updated(Order $order): void {
  if($order->wasChanged('status')) $this->record($order,'Order status updated','Order status: '.$order->status,'Order status: '.$order->status);
  if($order->wasChanged('payment_status')) $this->record($order,'Payment status updated','Payment status: '.$order->payment_status,'Payment status: '.$order->payment_status);
 }
 private function record(Order $order,string $title,string $customer,string $seller): void {
  $recipients=[];
  if($order->user_id) $recipients[]=[User::class,$order->user_id,$customer];
  $owner=Vendor::where('shop_id',$order->shop_id)->where('is_owner',true)->where('is_active',true)->first();
  if($owner) $recipients[]=[$owner->getMorphClass(),$owner->id,$seller];
  if (config('order_notifications.email_enabled')) {
   if ($order->user_id === null && config('order_notifications.guest_email_enabled')) {
    \App\Services\GuestOrderEmails::record($order, $title);
   }
   $emails = [];
   if ($order->user_id) $emails[] = [User::class, (int)$order->user_id, $customer];
   if ($owner) $emails[] = [Vendor::class, (int)$owner->id, $seller];
   foreach ($emails as [$type, $id, $message]) {
    $number = (string)$order->order_number;
    $shopId = (int)$order->shop_id;
    $event=match($title){'Order placed'=>'placed','Order status updated'=>'status:'.$order->status,'Payment status updated'=>'payment:'.$order->payment_status,default=>null};
    $key=$event===null?null:json_encode([(int)$order->id,$shopId,$type,$id,$event],JSON_THROW_ON_ERROR);
    \App\Services\NotificationOutbox::add('order',[$type,$id,$shopId,$number,$title,$message],$key);
   }
  }
  foreach($recipients as [$type,$id,$message]) { DB::table('notifications')->insert(['id'=>(string)Str::uuid(),'type'=>'order_update','notifiable_type'=>$type,'notifiable_id'=>$id,'data'=>json_encode(['title'=>$title,'message'=>$message,'order_id'=>$order->id,'shop_id'=>$order->shop_id],JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
   \App\Services\NotificationRealtime::changed($type,(int)$id);
  }
 }
}
