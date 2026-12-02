<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Services\PrepaidCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cookie};
class PrepaidCheckoutController extends Controller {
 private function own(Request $r,string $id):object {
  $a=DB::table('checkout_payment_attempts')->where('id',$id)->first();abort_unless($a,404);
  abort_unless($a->user_id ? ($r->user('web')?->is_active && (int)$r->user('web')->id===(int)$a->user_id) : (!$r->user('web') && hash_equals((string)session('prepaid_checkout'),$id)),404);return $a;
 }
 public function show(Request $r,string $attempt,PrepaidCheckout $s){$a=$this->own($r,$attempt);if(in_array($a->status,['initializing','pending','captured','review','expired'],true)){try{$s->recheck($a);}catch(\Throwable $e){report($e);return response()->view('frontend.checkout.prepaid',['attempt'=>(object)array_merge((array)$a,['status'=>'review'])])->header('Cache-Control','no-store');}$a=$this->own($r,$attempt);}if($a->status==='completed')return $this->complete($r,$a,$s);return response()->view('frontend.checkout.prepaid',['attempt'=>$a])->header('Cache-Control','no-store');}
 public function verify(Request $r,string $attempt,PrepaidCheckout $s){$a=$this->own($r,$attempt);$d=$r->validate(['razorpay_order_id'=>'required|string|max:100','razorpay_payment_id'=>'required|string|max:100','razorpay_signature'=>'required|string|size:64']);abort_unless($a->gateway_order_id && $a->gateway_order_id===$d['razorpay_order_id'] && hash_equals(hash_hmac('sha256',$a->gateway_order_id.'|'.$d['razorpay_payment_id'],config('razorpay.secret')),$d['razorpay_signature']),403);try{$s->capture($a,$d['razorpay_payment_id']);}catch(\Throwable $e){report($e);DB::table('checkout_payment_attempts')->where('id',$a->id)->where('status','pending')->update(['status'=>'review','updated_at'=>now()]);return redirect()->route('frontend.prepaid.show',$a->id)->with('error','Payment verification needs review. Do not pay again if debited.');}return redirect()->route('frontend.prepaid.show',$a->id);}
 private function complete(Request $r,object $a,PrepaidCheckout $s){$p=$s->payload($a);$order=\App\Models\Order::findOrFail($a->order_id);if(!$a->user_id){abort_unless(!$order->user_id,403);session(['guest_order_secret'=>$p['secret']]);if(session('cart')==$p['cart']){session(['cart'=>[]]);Cookie::queue(Cookie::forget('guest_cart','/'));}session()->forget(['guest_checkout_token','guest_checkout_secret','guest_checkout_cart','guest_email_challenge']);}else{session()->forget(['cart','checkout_token','checkout_cart']);}if(count($p['allocations']??[])>1)return redirect()->route($a->user_id?'frontend.orders.index':'frontend.guest.orders')->with('success','Payment verified. All shop orders placed successfully.');return redirect()->route($a->user_id?'frontend.orders.show':'frontend.guest.show',$order)->with('success','Payment verified. Order placed successfully.');}
}
