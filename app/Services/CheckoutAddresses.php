<?php
namespace App\Services;
use App\Models\User;
/** Build address snapshots using only the authenticated customer's saved addresses. */
class CheckoutAddresses {
 public static function selection(User $user,int|array $selection):array {
  $ids=is_array($selection)?$selection:['shipping'=>$selection,'billing'=>$selection];
  $shipping=$user->addresses()->with(['country','state'])->lockForUpdate()->findOrFail((int)$ids['shipping']);
  $billing=(int)($ids['billing']??$shipping->id)===(int)$shipping->id?$shipping:$user->addresses()->with(['country','state'])->lockForUpdate()->findOrFail((int)$ids['billing']);
  $snapshot=static function($a){return $a->only(['first_name','last_name','phone','phone_code','address_line_1','address_line_2','city','postal_code'])+['country'=>['name'=>$a->country->name],'state'=>$a->state?['name'=>$a->state->name]:null];};
  return $snapshot($shipping)+['billing'=>$snapshot($billing),'customer_note'=>is_string($ids['customer_note']??null)?mb_substr(trim($ids['customer_note']),0,1000):null];
 }
 public static function hydrate(array $address):object {
  foreach(['country','state'] as $key)$address[$key]=isset($address[$key])?(object)$address[$key]:null;
  if(isset($address['billing']))$address['billing']=self::hydrate((array)$address['billing']);
  return (object)$address;
 }
}
