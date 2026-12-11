<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Mail,URL,Cache};
class SendStorefrontCampaigns extends Command {
 protected $signature='storefront:send-campaigns';
 protected $description='Deliver due newsletter campaigns in bounded batches';
 public function handle():int {
  if (!config('storefront.enabled')) { $this->info('Private storefront disabled.'); return self::SUCCESS; }

  if(!config('storefront_campaigns.enabled') || config('release.hosted_demo') || app()->environment('testing')) return self::SUCCESS;
  if(config('mail.mailers.'.config('mail.default').'.transport')!=='smtp'){ $this->error('Configure an SMTP mailer before enabling campaigns.');return self::FAILURE;}
  $lock=Cache::lock('storefront-campaign-delivery',300);if(!$lock->get())return self::SUCCESS;
  try {
   $c=DB::table('storefront_campaigns')->where('status','scheduled')->where('scheduled_at','<=',now())->orderBy('scheduled_at')->orderBy('id')->first();if(!$c)return self::SUCCESS;
   $rows=DB::table('storefront_newsletter_subscriptions')->where('id','>',$c->cursor)->where('id','<=',$c->audience_max_id)->whereNotNull('confirmed_at')->where('confirmed_at','<=',$c->audience_at)->whereNull('unsubscribed_at')->orderBy('id')->limit(10)->get(['id']);
   foreach($rows as $row){
    if(!DB::table('storefront_campaigns')->where('id',$c->id)->where('status','scheduled')->exists())break;
    $s=DB::table('storefront_newsletter_subscriptions')->where('id',$row->id)->whereNotNull('confirmed_at')->where('confirmed_at','<=',$c->audience_at)->whereNull('unsubscribed_at')->first();
    if($s && DB::table('storefront_campaign_deliveries')->insertOrIgnore(['campaign_id'=>$c->id,'subscriber_id'=>$s->id,'status'=>'claimed','created_at'=>now(),'updated_at'=>now()])){
     // A crash after claiming is intentionally never retried automatically: SMTP acceptance may be uncertain.
     $status='sent';try {$link=URL::signedRoute('frontend.storefront.newsletter.unsubscribe',['token'=>$s->token]);Mail::raw($c->body."\n\nUnsubscribe: ".$link,fn($m)=>$m->to($s->email)->subject($c->subject));}catch(\Throwable $e){$status='failed';$this->warn('A campaign delivery failed or is uncertain. No automatic retry.');}
     DB::transaction(function()use($c,$s,$status){DB::table('storefront_campaign_deliveries')->where('campaign_id',$c->id)->where('subscriber_id',$s->id)->update(['status'=>$status,'updated_at'=>now()]);DB::table('storefront_campaigns')->where('id',$c->id)->increment($status,1);});
    }
    DB::table('storefront_campaigns')->where('id',$c->id)->where('cursor','<',$row->id)->update(['cursor'=>$row->id,'updated_at'=>now()]);
   }
   if($rows->count()<10)DB::table('storefront_campaigns')->where('id',$c->id)->where('status','scheduled')->update(['status'=>'completed','updated_at'=>now()]);
  }finally{$lock->release();}return self::SUCCESS;
 }
}
