<?php
namespace App\Services;
use App\Models\{Order,User};
use Illuminate\Support\Facades\{DB,URL};
class GuestOrderAccess {
 public static function batch(Order $order) {
  return DB::table('guest_checkouts')->join('guest_checkout_orders','guest_checkouts.token','=','guest_checkout_orders.token')->where('order_id',$order->id)->whereNotNull('email_verified_at')->where('verified_email',strtolower(trim((string)$order->customer_email)))->select('guest_checkouts.*')->first();
 }
 public static function link(Order $order):?string {
  $batch=self::batch($order); if(!$batch || $order->user_id!==null)return null;
  return URL::temporarySignedRoute(StorefrontPages::active()?'frontend.storefront.guest.track':'frontend.guest.track',now()->addHours(24),['order'=>$order->getRouteKey(),'proof'=>hash('sha256',$batch->secret_hash.'|'.$batch->verified_email)]);
 }
 public static function claim(User $user):int {
  if(!$user->is_active || !$user->email_verified_at)return 0;
  return DB::transaction(function()use($user){
   $u=User::lockForUpdate()->findOrFail($user->id); if(!$u->is_active || !$u->email_verified_at)return 0;
   $email=strtolower(trim($u->email));
   $ids=DB::table('guest_checkout_orders')->join('guest_checkouts','guest_checkouts.token','=','guest_checkout_orders.token')->whereNotNull('email_verified_at')->where('verified_email',$email)->pluck('order_id');
   $orders=Order::whereIn('id',$ids)->whereNull('user_id')->whereRaw('LOWER(customer_email) = ?',[$email])->orderBy('id')->lockForUpdate()->get();
   foreach($orders as $order){$order->user_id=$u->id;$order->save();}
   if(!$u->phone && ($last=$orders->last())){$u->phone=$last->customer_phone;$u->phone_code=$last->customer_phone_code;$u->save();}
   return $orders->count();
  },3);
 }
}
