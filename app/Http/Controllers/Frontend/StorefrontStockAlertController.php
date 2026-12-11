<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\{StorefrontStockAlerts,TransactionalMail};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,URL,RateLimiter};
class StorefrontStockAlertController extends Controller {
 public function store(Request $r,Product $product,StorefrontStockAlerts $alerts){
  $p=Product::storefrontVisible()->with('variants.color','variants.size')->findOrFail($product->id);
  $r->validate(['variant_key'=>'nullable|integer|in:0']);
  $keyVariant=0;
  if($alerts->available($p,$keyVariant))return back()->with('success','This product is already in stock.');
  $u=$r->user('web');
  if($u){
   abort_unless($u->is_active,403);
   $email=mb_strtolower(trim($u->email));
  }else{
   $d=$r->validate(['stock_name'=>'required|string|max:120','stock_email'=>'required|email:rfc|max:254']);
   $email=mb_strtolower(trim($d['stock_email']));
  }
  if($u && $u->is_active && $u->email_verified_at && mb_strtolower($u->email)===$email){
   DB::table('storefront_stock_alerts')->upsert([['product_id'=>$p->id,'variant_key'=>$keyVariant,'user_id'=>$u->id,'email'=>$u->email,'sent_at'=>null,'next_attempt_at'=>null,'created_at'=>now(),'updated_at'=>now()]],['product_id','user_id','variant_key'],['email','sent_at','next_attempt_at','updated_at']);
   return back()->with('success','We will email you when this product is available again.');
  }
  $table=DB::table('storefront_guest_stock_alerts');
  $table->insertOrIgnore(['product_id'=>$p->id,'variant_key'=>$keyVariant,'email'=>$email,'created_at'=>now(),'updated_at'=>now()]);
  $row=DB::table('storefront_guest_stock_alerts')->where('product_id',$p->id)->where('email',$email)->where('variant_key',$keyVariant)->first();
  if($row->confirmed_at && !$row->sent_at)return back()->with('success','Check your email for confirmation if required.');
  $key='stock-confirm:'.hash('sha256',$email);
  if(RateLimiter::tooManyAttempts($key,3))return back()->with('success','Check your email for confirmation if required.');
  $claimed=DB::table('storefront_guest_stock_alerts')->where('id',$row->id)->where(fn($q)=>$q->whereNull('confirmation_sent_at')->orWhere('confirmation_sent_at','<=',now()->subHour()))->update(['confirmation_sent_at'=>now(),'confirmed_at'=>null,'sent_at'=>null,'next_attempt_at'=>null,'updated_at'=>now()]);
  if($claimed){
   RateLimiter::hit($key,86400);
   try {
    $url=URL::temporarySignedRoute('frontend.storefront.stock-alert.confirm',now()->addDay(),['alert'=>$row->id,'email_hash'=>hash('sha256',$email)]);
    TransactionalMail::send($email,'storefront_stock_confirm','Confirm your stock alert','Confirm to receive one email when '.$alerts->label($p,$keyVariant).' is back in stock.',$url,'Confirm stock alert',null,'If you did not request this alert, ignore this email.');
   }catch(\Throwable $e){report($e);DB::table('storefront_guest_stock_alerts')->where('id',$row->id)->update(['confirmation_sent_at'=>null]);return back()->with('error','Unable to send the confirmation email. Please try again later.');}
  }
  return back()->with('success','Check your email to confirm your stock alert.');
 }
 public function confirm(Request $r,int $alert){
  abort_unless($r->hasValidSignature(),403);
  $row=DB::table('storefront_guest_stock_alerts')->find($alert);
  abort_unless($row && hash_equals(hash('sha256',$row->email),(string)$r->query('email_hash')),404);
  $p=Product::storefrontVisible()->findOrFail($row->product_id);
  DB::table('storefront_guest_stock_alerts')->where('id',$alert)->whereNull('confirmed_at')->update(['confirmed_at'=>now(),'updated_at'=>now()]);
  return redirect()->route('frontend.storefront.products.show',$p->slug)->with('success','Stock alert confirmed. We will email you when this product is available.');
 }
}
