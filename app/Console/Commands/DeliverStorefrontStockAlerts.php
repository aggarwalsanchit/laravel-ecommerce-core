<?php
namespace App\Console\Commands;
use App\Models\{Product,User};
use App\Services\{StorefrontStockAlerts,TransactionalMail};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class DeliverStorefrontStockAlerts extends Command {
 protected $signature='storefront:stock-alerts';
 protected $description='Send requested back-in-stock alerts for available products';
 public function handle(StorefrontStockAlerts $alerts):int {
  if (!config('storefront.enabled')) { $this->info('Private storefront disabled.'); return self::SUCCESS; }

  DB::table('storefront_stock_alerts')->whereNull('sent_at')->where(fn($q)=>$q->whereNull('next_attempt_at')->orWhere('next_attempt_at','<=',now()))->orderBy('id')->chunkById(100,function($rows)use($alerts){foreach($rows as $row){
   $u=User::find($row->user_id);if(!$u||!$u->is_active||!$u->email_verified_at||$u->email!==$row->email){DB::table('storefront_stock_alerts')->where('id',$row->id)->delete();continue;}
   $p=Product::storefrontVisible()->with('variants.color','variants.size')->find($row->product_id);if(!$p||!$alerts->available($p,(int)$row->variant_key))continue;
   // Atomic claim prevents concurrent workers from sending the same message.
   if(!DB::table('storefront_stock_alerts')->where('id',$row->id)->whereNull('sent_at')->where(fn($q)=>$q->whereNull('next_attempt_at')->orWhere('next_attempt_at','<=',now()))->update(['next_attempt_at'=>now()->addMinutes(30)]))continue;
   try{TransactionalMail::send($u->email,'storefront_stock_available','Back in stock: '.$alerts->label($p,(int)$row->variant_key),$alerts->label($p,(int)$row->variant_key).' is available again. Stock may change before checkout.',route('frontend.storefront.products.show',$p->slug),'View product');DB::table('storefront_stock_alerts')->where('id',$row->id)->update(['sent_at'=>now(),'updated_at'=>now()]);}catch(\Throwable $e){report($e);}
  }});
  DB::table('storefront_guest_stock_alerts')->whereNotNull('confirmed_at')->whereNull('sent_at')->where(fn($q)=>$q->whereNull('next_attempt_at')->orWhere('next_attempt_at','<=',now()))->orderBy('id')->chunkById(100,function($rows)use($alerts){foreach($rows as $row){
   $p=Product::storefrontVisible()->with('variants.color','variants.size')->find($row->product_id);if(!$p||!$alerts->available($p,(int)$row->variant_key))continue;
   if(!DB::table('storefront_guest_stock_alerts')->where('id',$row->id)->whereNotNull('confirmed_at')->whereNull('sent_at')->where(fn($q)=>$q->whereNull('next_attempt_at')->orWhere('next_attempt_at','<=',now()))->update(['next_attempt_at'=>now()->addMinutes(30)]))continue;
   try{TransactionalMail::send($row->email,'storefront_stock_available','Back in stock: '.$alerts->label($p,(int)$row->variant_key),$alerts->label($p,(int)$row->variant_key).' is available again. Stock may change before checkout.',route('frontend.storefront.products.show',$p->slug),'View product');DB::table('storefront_guest_stock_alerts')->where('id',$row->id)->update(['sent_at'=>now(),'updated_at'=>now()]);}catch(\Throwable $e){report($e);}
  }});return self::SUCCESS;
 }
}
