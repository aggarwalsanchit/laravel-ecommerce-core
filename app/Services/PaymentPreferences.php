<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class PaymentPreferences {
 public function allowsOnlineForLines(array $lines):bool {
  if(!$this->allows('razorpay') || !$lines || !str_starts_with((string)config('razorpay.key'),'rzp_test_'))return false;
  $ids=collect($lines)->map(fn($line)=>$line['product']->shop_id)->unique();
  return ($ids->count()===1 || self::multiShopTestEnabled()) && DB::table('shops')->whereIn('id',$ids)->where('accepts_razorpay',true)->count()===$ids->count();
 }
 public static function multiShopTestEnabled():bool {return app()->environment(['local','testing']) && str_starts_with((string)config('razorpay.key'),'rzp_test_');}
 public function allows(string $method):bool {
  $p=DB::table('payment_preferences')->where('id',1)->first();
  return match($method){'cod'=>(bool)($p->cod_enabled??false),'razorpay'=>(bool)($p->online_enabled??false)&&app(RazorpayService::class)->enabled(),default=>false};
 }
}
