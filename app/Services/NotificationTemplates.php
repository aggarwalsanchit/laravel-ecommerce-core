<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class NotificationTemplates {
 public const SECURITY = ['customer_reset'=>'Customer password reset','vendor_reset'=>'Vendor password reset','customer_verify'=>'Customer registration / email verification','vendor_verify'=>'Vendor registration / email verification','admin_verify'=>'Admin email verification','guest_otp'=>'Guest checkout verification code','guest_tracking'=>'Guest order recovery','password_changed'=>'Password changed','checkout_payment_failed'=>'Checkout payment attempt unsuccessful'];
 public const BUSINESS = ['New customer registration','New vendor registration','New order','Shop awaiting review','Shop status updated','Product moderation updated','Product awaiting review','Business application awaiting review','Documents awaiting review','Bank details awaiting review','Tax details awaiting review','Attribute request awaiting review','Attribute request reviewed','Catalog request awaiting review','Catalog request reviewed','Low stock','Out of stock','Order refund updated','Subscription period ending','Subscription payment confirmed','Subscription payment unsuccessful','Subscription renewal paid','Subscription cancellation requested','Subscription renewal needs attention','Subscription mandate ended','Subscription mandate active','Subscription mandate updated','Subscription period expired','Shop document reviewed','Shop profile change reviewed','Shop documents accepted','Settlement simulated','Route test transfer processed','Exchange status updated','Order cancelled','Shop approved','Shop rejected','Shop suspended','Shop reactivated','Shop document accepted','Shop document rejected','Shop profile change accepted','Shop profile change rejected'];
 public static function key(string $title):string {return 'business_'.substr(hash('sha256',$title),0,24);}
 public static function events():array {
  $events=NotificationPreferences::EVENTS+self::SECURITY;
  foreach(self::BUSINESS as $title)$events[self::key($title)]=$title;
  foreach(GuestOrderEmails::EVENTS as $event=>$text)$events['order_'.$event]=$text[0];
  return $events;
 }
 public static function render(string $title,string $message,string $order='',?string $event=null):array {
  $fallback=NotificationPreferences::event($title);
  if($event && str_starts_with($event,'order_'))$fallback=$event==='order_placed'?'order_created':(str_starts_with($event,'order_payment_')||$event==='order_paid'?'payment_status':'order_status');
  $key=$event??self::key($title);
  $row=DB::table('notification_templates')->where('event',$key)->first();
  if(!$row && !isset(self::SECURITY[$key]))$row=DB::table('notification_templates')->where('event',$fallback)->first();
  $vars=['{title}'=>$title,'{message}'=>$message,'{order}'=>$order,'{app}'=>config('app.name')];
  $subject=mb_substr(trim(preg_replace('/[\x00-\x1f\x7f]/u',' ',strtr($row->subject??'{title}',$vars))),0,180);
  return [$subject!==''?$subject:$title,strtr($row->body??'{message}',$vars)];
 }
 public static function orderEvent(string $title,string $message):?string {
  if($title==='Order placed')return 'order_placed';
  if($title==='Order status updated')$key=substr($message,strlen('Order status: '));
  elseif($title==='Payment status updated'){$status=substr($message,strlen('Payment status: '));$key=$status==='paid'?'paid':'payment_'.$status;}
  else return null;
  return isset(GuestOrderEmails::EVENTS[$key])?'order_'.$key:null;
 }
}
