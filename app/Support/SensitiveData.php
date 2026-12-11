<?php
namespace App\Support;
final class SensitiveData {
 public static function redact(mixed $value):mixed {
  if(is_object($value))$value=json_decode(json_encode($value),true);
  if(!is_array($value))return $value;
  foreach($value as $key=>$item){
   $normalized=strtolower(preg_replace('/([a-z])([A-Z])/','$1_$2',(string)$key));
   if(preg_match('/(?:^|_)(?:password|passwd|secret|token|otp|cvv|cvc|signature|authorization|cookie)(?:_|$)/',$normalized) || in_array($normalized,['api_key','key_id','access_code','recovery_code','email_code','bank_account_number','account_number','card_number','razorpay_key','razorpay_payment_id','razorpay_order_id'],true))$value[$key]='[REDACTED]';
   else $value[$key]=self::redact($item);
  }
  return $value;
 }
 public static function csvCell(mixed $value):mixed {
  if(!is_string($value))return $value;
  return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$value) ? "'".$value : $value;
 }
}
