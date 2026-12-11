<?php
namespace App\Services;
final class StorefrontPaymentDisplay {
 public static function methods($shop=null):array {
  $preferences=app(PaymentPreferences::class);$methods=[];
  if($preferences->allows('cod') && (!$shop || $shop->accepts_cod))$methods['cod']='Cash on delivery';
  if($preferences->allows('razorpay') && (!$shop || $shop->accepts_razorpay))$methods['razorpay']='Razorpay (test mode)';
  return $methods;
 }
}
