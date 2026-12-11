<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cookie,Mail,RateLimiter};
use App\Services\GuestOrderAccess;
use Illuminate\Support\Str;
class GuestCheckoutController extends Controller {
 public function index(Request $r,CheckoutService $s){
 if(!(\App\Models\WebsiteSetting::current()?->guest_checkout_enabled ?? true))return redirect()->route('frontend.cart.index')->withErrors(['checkout'=>'Guest checkout is disabled. Sign in to place your order.']);
 $cart=session('cart',[]);if(!$cart)return redirect()->route('frontend.cart.index');
 $lines=[];try { foreach($cart as $item)$lines[]=$s->line($item); } catch (\Illuminate\Validation\ValidationException $e) { return redirect()->route('frontend.cart.index')->withErrors($e->errors()); }
 $shipping=\App\Services\BasicShipping::quote($lines);$token=(string)Str::uuid();$secret=bin2hex(random_bytes(32));
 session(['guest_checkout_token'=>$token,'guest_checkout_secret'=>$secret,'guest_checkout_cart'=>$cart]);
 $data=compact('shipping','lines','token');
 if(\App\Services\StorefrontPages::active()){
  $code=trim((string)($r->validate(['coupon_code'=>'nullable|string|max:100'])['coupon_code']??''));
  $previewError=$code!==''?'Sign in to apply this coupon.':null;
  $data+=compact('code','previewError');
 }
 return view(\App\Services\StorefrontPages::view('frontend.checkout.guest'),$data);
 }
 public function sendCode(Request $r){
 abort_if($r->user('web'),403);
 abort_unless(\App\Models\WebsiteSetting::current()?->guest_checkout_enabled ?? true,403,'Guest checkout is disabled.');
 $email=strtolower(trim($r->validate(['email'=>'required|email|max:255'])['email']));
 $reply=function(string $message,int $status=200) use ($r) { if($r->expectsJson() && \App\Services\StorefrontPages::active()) return response()->json(['message'=>$message],$status); return $status===200?back()->with('success',$message)->withInput($r->except(['otp','_token'])):back()->withErrors(['email'=>$message])->withInput($r->except(['otp','_token'])); };
 $key='guest-code:'.hash('sha256',$email);$ip='guest-code-ip:'.hash('sha256',$r->ip());
 if(RateLimiter::tooManyAttempts($key,3)||RateLimiter::tooManyAttempts($ip,10))return $reply('Please wait before requesting another code.',429);
 $old=session('guest_email_challenge');if(is_array($old)&&($old['sent']??0)>time()-60)return $reply('Wait 60 seconds before resending.',429);
 RateLimiter::hit($key,600);RateLimiter::hit($ip,600);
 $code=(string)random_int(100000,999999);
 try{\App\Services\TransactionalMail::send($email,'guest_otp','Verify your checkout email','Enter this verification code to continue checkout.',null,null,$code,'The code expires in 10 minutes. Never share it.');}catch(\Throwable $e){report($e);return $reply('Unable to send verification code.',503);}
 session(['guest_email_challenge'=>['email'=>$email,'hash'=>hash_hmac('sha256',$code,config('app.key')),'sent'=>time(),'expires'=>time()+600,'attempts'=>0]]);
 return $reply('Verification code sent. Enter it below.');
 }
 public function store(Request $r,CheckoutService $s){
 abort_unless(\App\Models\WebsiteSetting::current()?->guest_checkout_enabled ?? true,403,'Guest checkout is disabled.');
 if(\App\Services\StorefrontPages::active())$r->validate(['terms_accepted'=>'required|accepted'],['terms_accepted.accepted'=>'You must agree to the website terms and conditions.','terms_accepted.required'=>'You must agree to the website terms and conditions.']);
 $d=$r->validate(['customer_note'=>'nullable|string|max:1000','token'=>'required|uuid','first_name'=>'required|string|max:100','last_name'=>'required|string|max:100','email'=>'required|email|max:255','phone'=>'required|string|max:30','phone_code'=>'nullable|string|max:20','address_line_1'=>'required|string|max:255','address_line_2'=>'nullable|string|max:255','city'=>'required|string|max:100','state'=>'required|string|max:100','country'=>'required|string|max:100','postal_code'=>'required|string|max:30','payment_method'=>'required|in:cod,razorpay']);
 abort_unless(hash_equals((string)session('guest_checkout_token'),$d['token']),419);
 $r->validate(['otp'=>'required|digits:6','billing_same'=>'nullable|boolean']);
 $email=strtolower(trim($d['email']));$challenge=session('guest_email_challenge');
 if(!is_array($challenge)||$challenge['email']!==$email||$challenge['expires']<time()||$challenge['attempts']>=5)throw \Illuminate\Validation\ValidationException::withMessages(['otp'=>'Request a new email verification code.']);
 $challenge['attempts']++;session(['guest_email_challenge'=>$challenge]);
 if(!hash_equals($challenge['hash'],hash_hmac('sha256',(string)$r->input('otp'),config('app.key'))))throw \Illuminate\Validation\ValidationException::withMessages(['otp'=>'Incorrect verification code.']);
 $d['email']=$email;$d['verified_email']=$email;
 if(!$r->boolean('billing_same')){
  $rules=[];foreach(['first_name','last_name','phone','phone_code','address_line_1','address_line_2','city','state','country','postal_code'] as $field)$rules['billing.'.$field]=in_array($field,['phone_code','address_line_2'])?'nullable|string|max:'.($field==='phone_code'?20:255):'required|string|max:'.(in_array($field,['phone','postal_code'])?30:($field==='address_line_1'?255:100));
  $b=$r->validate($rules)['billing'];$b['phone_code']=\App\Services\StorefrontPages::active()?self::checkoutPhoneCode($b['country'],$b['phone']):($b['phone_code']??null);$b['address_line_2']=$b['address_line_2']??null;$b['state']=(object)['name'=>$b['state']];$b['country']=(object)['name'=>$b['country']];$d['billing']=$b;
 }
 $secret=session('guest_checkout_secret');abort_unless(is_string($secret)&&strlen($secret)===64,419);
 $cart=session('cart',[]);if($cart!==session('guest_checkout_cart'))$s->fail('Your cart changed. Review checkout again.');
 if(\App\Services\StorefrontPages::active())$r->session()->put('sf_cart_note',trim((string)($d['customer_note']??'')));$d['phone_code']=\App\Services\StorefrontPages::active()?self::checkoutPhoneCode($d['country'],$d['phone']):($d['phone_code']??null);$d['address_line_2']=$d['address_line_2']??null;$d['state']=(object)['name'=>$d['state']];$d['country']=(object)['name'=>$d['country']];
 if($d['payment_method']==='razorpay'){if($previous=session('prepaid_checkout')){ $existing=\Illuminate\Support\Facades\DB::table('checkout_payment_attempts')->where('id',$previous)->first();if($existing && !$existing->user_id && !in_array($existing->status,['completed','expired'],true) )return redirect()->route('frontend.prepaid.show',$previous); } session(['prepaid_checkout'=>$d['token']]);$attempt=app(\App\Services\PrepaidCheckout::class)->start(null,$d,$cart,$d['token'],null,$secret);session(['prepaid_checkout'=>$attempt->id]);session()->forget('guest_email_challenge');return redirect()->route('frontend.prepaid.show',$attempt->id); }
 $ids=$s->placeGuest($d,$cart,$d['token'],hash('sha256',$secret),$d['payment_method']);
 session()->forget('guest_email_challenge');
 session(['guest_order_secret'=>$secret]);session()->put('cart',[]);session()->forget(['guest_checkout_token','guest_checkout_secret','guest_checkout_cart','sf_cart_note']);Cookie::queue(Cookie::forget('guest_cart','/'));
 return redirect()->route('frontend.guest.orders')->with('success','Order placed successfully.');
 }
 private static function checkoutPhoneCode(string $country,string $phone): ?string {
  $phone=ltrim($phone);
  if(str_starts_with($phone,'+')||str_starts_with($phone,'00'))return null;
  $code=ltrim(trim((string)\App\Models\Country::active()->where('name',$country)->value('phonecode')),'+');
  return preg_match('/^[0-9]{1,5}$/D',$code)?$code:null;
 }
 public function recover(Request $r){$code=$r->input('access_code');if(!is_string($code)||!preg_match('/^[a-f0-9]{64}$/D',$code))return back()->withErrors(['access_code'=>'Invalid access code.']);$d=['access_code'=>$code];$exists=DB::table('guest_checkouts')->where('secret_hash',hash('sha256',$d['access_code']))->exists();if(!$exists)return back()->withErrors(['access_code'=>'Invalid access code.']);$r->session()->regenerate();session(['guest_order_secret'=>$d['access_code']]);return redirect()->route('frontend.guest.orders');}
 public static function owns(Order $order):bool { if($order->user_id===null && (int)session('guest_tracking_order')===(int)$order->id && (int)session('guest_tracking_until')>=time() && GuestOrderAccess::batch($order))return true; $secret=session('guest_order_secret');return $order->user_id===null && is_string($secret) && DB::table('guest_checkout_orders')->join('guest_checkouts','guest_checkouts.token','=','guest_checkout_orders.token')->where('order_id',$order->id)->where('secret_hash',hash('sha256',$secret))->exists(); }
 public function orders(){ $secret=session('guest_order_secret');$orders=is_string($secret)?Order::whereNull('user_id')->whereIn('id',DB::table('guest_checkout_orders')->join('guest_checkouts','guest_checkouts.token','=','guest_checkout_orders.token')->where('secret_hash',hash('sha256',$secret))->select('order_id'))->get():collect();return response()->view(\App\Services\StorefrontPages::view('frontend.checkout.guest-orders'),compact('orders','secret'))->header('Cache-Control','no-store'); }
 public function sendTracking(Request $r){
 $d=$r->validate(['email'=>'required|email|max:255','order_number'=>'required|string|max:100']);
 $email=strtolower(trim($d['email']));$key='guest-track:'.hash('sha256',$email);
 if(!RateLimiter::tooManyAttempts($key,5)){
  RateLimiter::hit($key,600);
  $code=trim($d['order_number']);
  $matching=Order::whereNull('user_id')->whereRaw('LOWER(customer_email) = ?',[$email]);
  $order=(clone $matching)->where('order_number',$code)->first();
  if(!$order && \App\Services\StorefrontPages::active() && $code!==''){
   $matches=(clone $matching)->whereHas('shipments',fn($q)=>$q->where('tracking_number',$code))->limit(2)->get();
   if($matches->count()===1)$order=$matches->first();
  }
  if($order && ($url=GuestOrderAccess::link($order)))try{\App\Services\TransactionalMail::send($email,'guest_tracking','Your order tracking link','Use the private button below to view your order.',$url,'Track order',null,'This link expires in 24 hours. Keep it private.');}catch(\Throwable $e){report($e);}
 }
 return back()->with('success','If a matching verified guest order exists, a tracking link will be sent.');
 }
 public function track(Request $r,Order $order){
 $batch=GuestOrderAccess::batch($order);abort_unless($order->user_id===null && $batch && hash_equals(hash('sha256',$batch->secret_hash.'|'.$batch->verified_email),(string)$r->query('proof')),403);
 $r->session()->regenerate();session(['guest_tracking_order'=>$order->id,'guest_tracking_until'=>time()+1800]);
 return redirect()->route('frontend.guest.show',$order)->header('Referrer-Policy','no-referrer')->header('Cache-Control','no-store');
 }
 public function show(Order $order){abort_unless(self::owns($order),403);$order->load(['items','shippingAddress','payments','statusHistory']);return response()->view(\App\Services\StorefrontPages::view('frontend.orders.show'),compact('order'))->header('Cache-Control','no-store');}

 public function cancel(Request $r, Order $order, \App\Services\OrderCancellation $service) { abort_unless(self::owns($order),403); $d=$r->validate(['cancellation_reason'=>'required|string|max:500']); $service->cancel($order,$d['cancellation_reason'],'guest'); return back()->with('success','Order cancelled. Any collected payment must be refunded separately.'); }
}
