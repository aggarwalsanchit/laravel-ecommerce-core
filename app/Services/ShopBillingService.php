<?php
namespace App\Services;
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
class ShopBillingService {
 public function activeSubscription(Shop $shop): ?object {
  if (!$shop->isThirdParty() || !$shop->isVerified()) return null;
  return DB::table('shop_subscriptions')->where('shop_id',$shop->id)->where('status','active')->whereNotNull('payment_reference')->where('starts_at','<=',now())->where('ends_at','>',now())->orderByDesc('ends_at')->first();
 }
 public function terms(Shop $shop): array {
  $sub=$this->activeSubscription($shop);
  return ['billing_model'=>$shop->isOwnStore()?'exempt':($sub?'subscription':'commission'),'subscription_id'=>$sub?->id,'commission_rate'=>$shop->isOwnStore()||$sub?0:(int)$shop->commission_rate,'priority'=>$sub?->priority??0];
 }
}
