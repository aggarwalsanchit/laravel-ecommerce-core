<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Razorpay\Api\Api;
class PaymentSettingsController extends Controller {
 private function guard(Request $r):void {abort_unless($r->user('admin')?->hasRole('super_admin'),403);}
 public function index(Request $r){$this->guard($r);return view('management.pages.payment-settings',['preferences'=>DB::table('payment_preferences')->where('id',1)->first(),'configured'=>app(RazorpayService::class)->enabled(),'mode'=>str_starts_with((string)config('razorpay.key'),'rzp_test_')?'Test':(str_starts_with((string)config('razorpay.key'),'rzp_live_')?'Live':'Unknown'),'history'=>DB::table('payment_preference_history')->latest('id')->paginate(20)]);}
 public function update(Request $r){$this->guard($r);$d=$r->validate(['cod_enabled'=>'required|boolean','online_enabled'=>'required|boolean','password'=>'required|string|max:255']);abort_unless(Hash::check($d['password'],$r->user('admin')->password),403);DB::transaction(function()use($r,$d){DB::table('payment_preferences')->where('id',1)->lockForUpdate()->first();$values=['cod_enabled'=>(bool)$d['cod_enabled'],'online_enabled'=>(bool)$d['online_enabled']];DB::table('payment_preferences')->where('id',1)->update($values+['updated_at'=>now()]);DB::table('payment_preference_history')->insert($values+['admin_id'=>$r->user('admin')->id,'created_at'=>now()]);});if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Payment preferences saved.']); return back()->with('success','Payment preferences saved.');}
 public function test(Request $r){$this->guard($r);abort_unless(app(RazorpayService::class)->enabled(),503);try{(new Api(config('razorpay.key'),config('razorpay.secret')))->order->all(['count'=>1]);}catch(\Throwable $e){if ($r->expectsJson()) return response()->json(['success'=>false,'message'=>'Connection failed. Check credentials and network.'],422);return back()->withErrors(['gateway'=>'Connection failed. Check credentials and network.']);}if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Gateway read-only connection test passed.']); return back()->with('success','Gateway read-only connection test passed.');}
}
