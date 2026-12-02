<?php
namespace App\Console\Commands;
use App\Services\BusinessAlerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class SubscriptionExpiryAlerts extends Command {
 protected $signature='notifications:subscription-expiry';
 protected $description='Notify shop owners of approaching paid entitlement expiry';
 public function handle(BusinessAlerts $alerts):int {
  DB::table('shop_subscriptions')->where('status','active')->whereNotNull('payment_reference')->where('starts_at','<=',now())->where('ends_at','>',now())->where('ends_at','<=',now()->addDays(7))->orderBy('id')->chunkById(100,function($rows)use($alerts){foreach($rows as $s){
   if(DB::table('shop_subscriptions')->where('shop_id',$s->shop_id)->where('status','active')->whereNotNull('payment_reference')->where('ends_at','>',$s->ends_at)->exists())continue;
   $alerts->owner((int)$s->shop_id,'Subscription period ending','Your current paid subscription period ends on '.$s->ends_at.'. Review your billing settings.','subscription-expiry:'.$s->id.':'.$s->ends_at);
  }});
  DB::table('shop_subscriptions')->where('status','active')->whereNotNull('payment_reference')->where('ends_at','<=',now())->where('ends_at','>',now()->subDays(7))->chunkById(100,function($rows)use($alerts){foreach($rows as $s){
   if(DB::table('shop_subscriptions')->where('shop_id',$s->shop_id)->where('status','active')->whereNotNull('payment_reference')->where('ends_at','>',$s->ends_at)->exists())continue;
   $alerts->owner((int)$s->shop_id,'Subscription period expired','Your paid subscription period has ended. Standard commission applies to new orders without another active paid period.','subscription-ended:'.$s->id);
  }});return self::SUCCESS;
 }
}
