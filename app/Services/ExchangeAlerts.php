<?php
namespace App\Services;
use App\Models\{Order,User,Vendor};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class ExchangeAlerts {
 public function record(Order $order,int $id,string $status):void {
  if(DB::transactionLevel()<1) throw new \LogicException('Exchange transaction required');
  $title='Exchange status updated';
  $message='Exchange #'.$id.': '.str_replace('_',' ',$status).'.';
  $actors=[];
  if($order->user_id && ($u=User::where('is_active',true)->find($order->user_id))) $actors[]=$u;
  if($v=Vendor::where('shop_id',$order->shop_id)->where('is_owner',true)->where('is_active',true)->first()) $actors[]=$v;
  foreach($actors as $actor){
   if(!NotificationPreferences::allows($actor,$title)) continue;
   $key=hash('sha256','exchange|'.$id.'|'.$status.'|'.$actor->getMorphClass().'|'.$actor->id);
   if(!DB::table('business_alert_keys')->insertOrIgnore(['event_key'=>$key,'created_at'=>now()])) continue;
   DB::table('notifications')->insert(['id'=>(string)Str::uuid(),'type'=>'business_alert','notifiable_type'=>$actor->getMorphClass(),'notifiable_id'=>$actor->id,'data'=>json_encode(['title'=>$title,'message'=>$message,'order_id'=>$order->id,'shop_id'=>$order->shop_id],JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
   NotificationRealtime::changed($actor->getMorphClass(),(int)$actor->id);
   if(config('order_notifications.email_enabled'))NotificationOutbox::add('order',[$actor::class,(int)$actor->id,(int)$order->shop_id,$order->order_number,$title,$message],$key);
  }
 }
}
