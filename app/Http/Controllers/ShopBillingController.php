<?php
namespace App\Http\Controllers;
use App\Models\Vendor\Shop;
use App\Services\ShopBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
class ShopBillingController extends Controller {
 private function admin(): void { $a=Auth::guard('admin')->user(); abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403); }
 private function owner(): Shop { $v=Auth::guard('vendor')->user(); abort_unless($v && $v->is_active && $v->is_owner && $v->hasRole('store_owner'),403); $s=$v->shop; abort_unless($s && $s->isVerified() && $s->isThirdParty(),403); return $s; }
 public function adminReceipt(int $id,\App\Services\SubscriptionReceipt $service){$this->admin();return $service->download($id);}
 public function vendorReceipt(int $id,\App\Services\SubscriptionReceipt $service){return $service->download($id,(int)$this->owner()->id);}
 public function adminCommissionPdf(Request $r,\App\Services\FinancialStatementPdf $pdf){$this->admin();return $pdf->download($r,null,'commission');}
 public function vendorCommissionPdf(Request $r,\App\Services\FinancialStatementPdf $pdf){return $pdf->download($r,(int)$this->owner()->id,'commission');}
 public function adminCommission(\App\Services\BillingReports $service){$this->admin();return $service->commission();}
 public function vendorCommission(\App\Services\BillingReports $service){return $service->commission((int)$this->owner()->id);}
 public function adminIndex(){ $this->admin(); return view('management.pages.billing',['admin'=>true,'plans'=>DB::table('subscription_plans')->orderBy('id')->paginate(20),'subscriptions'=>DB::table('shop_subscriptions')->latest('id')->paginate(20,['*'],'subscriptions_page'),'terms'=>null]); }
 public function savePlan(Request $r){ $this->admin(); $d=$r->validate(['name'=>'required|string|max:100','monthly_paise'=>'required|integer|min:1|max:100000000','yearly_paise'=>'required|integer|min:1|max:100000000','priority'=>'required|integer|min:0|max:100']); DB::table('subscription_plans')->insert($d+['active'=>true,'created_at'=>now(),'updated_at'=>now()]); return back()->with('success','Plan created.'); }
 public function disablePlan(int $id){ $this->admin(); DB::table('subscription_plans')->where('id',$id)->update(['active'=>false,'updated_at'=>now()]); return back()->with('success','Plan disabled for new purchases.'); }
 public function vendorIndex(ShopBillingService $billing){ $s=$this->owner(); return view('management.pages.billing',['admin'=>false,'plans'=>DB::table('subscription_plans')->where('active',true)->paginate(20),'subscriptions'=>DB::table('shop_subscriptions')->where('shop_id',$s->id)->latest('id')->paginate(20,['*'],'subscriptions_page'),'terms'=>$billing->terms($s),'standardCommission'=>(int)$s->commission_rate,'activeSubscription'=>$billing->activeSubscription($s),'mandate'=>\App\Services\RecurringSubscriptionService::open((int)$s->id)->latest('id')->first(),'pendingGatewayPayment'=>DB::table('shop_subscriptions')->where('shop_id',$s->id)->where('status','pending')->where(fn($q)=>$q->whereNotNull('gateway_order_id')->orWhereNotNull('gateway_creation_started_at'))->exists()]); }
 public function recurring(Request $r, \App\Services\RecurringSubscriptionService $service){$d=$r->validate(['plan_id'=>'required|integer','cycle'=>'required|in:monthly,yearly']);$mandate=$service->start($this->owner(),$d['plan_id'],$d['cycle']);return view('management.pages.recurring-payment',compact('mandate'));}
 public function cancelRecurring(\App\Services\RecurringSubscriptionService $service){$service->cancel($this->owner());return back()->with('success','Cancellation requested for the end of the paid cycle.');}
 public function select(Request $r, ShopBillingService $billing){ $s=$this->owner(); $d=$r->validate(['plan_id'=>'required|integer|min:1','cycle'=>'required|in:monthly,yearly']); DB::transaction(function()use($s,$d,$billing){ $s=Shop::whereKey($s->id)->lockForUpdate()->firstOrFail(); abort_unless($s->isVerified() && $s->isThirdParty(),403); abort_if(DB::table('shop_subscriptions')->where('shop_id',$s->id)->where('status','pending')->where(fn($q)=>$q->whereNotNull('gateway_order_id')->orWhereNotNull('gateway_creation_started_at'))->exists(),409,'Resolve the existing payment first.'); abort_if(\App\Services\RecurringSubscriptionService::open((int)$s->id)->exists(),409,'Recurring mandate requires review before prepaid purchase.'); $p=DB::table('subscription_plans')->where('id',$d['plan_id'])->where('active',true)->lockForUpdate()->first(); abort_unless($p,404); DB::table('shop_subscriptions')->where('shop_id',$s->id)->where('status','pending')->whereNull('gateway_order_id')->whereNull('gateway_creation_started_at')->update(['status'=>'cancelled','updated_at'=>now()]); DB::table('shop_subscriptions')->insert(['shop_id'=>$s->id,'subscription_plan_id'=>$p->id,'plan_name'=>$p->name,'cycle'=>$d['cycle'],'amount_paise'=>$d['cycle']==='monthly'?$p->monthly_paise:$p->yearly_paise,'priority'=>$p->priority,'status'=>'pending','created_at'=>now(),'updated_at'=>now()]); },3); return back()->with('success','Plan selected. Pay to activate the subscription.'); }
 public function cancel(){
  $s=$this->owner();
  DB::transaction(function()use($s){
   $shop=Shop::whereKey($s->id)->lockForUpdate()->firstOrFail();
   abort_unless($shop->isVerified() && $shop->isThirdParty(),403);
   abort_if(DB::table('shop_subscriptions')->where('shop_id',$s->id)->where('status','pending')->where(fn($q)=>$q->whereNotNull('gateway_order_id')->orWhereNotNull('gateway_creation_started_at'))->exists(),409,'Resolve the existing subscription payment first.');
   abort_if(DB::table('recurring_mandates')->where('shop_id',$s->id)->whereNotIn('status',['cancel_requested','cancelled','completed','expired'])->exists(),409,'Cancel future recurring renewals or resolve the mandate before choosing commission.');
   DB::table('shop_subscriptions')->where('shop_id',$s->id)->where('status','pending')->whereNull('gateway_order_id')->whereNull('gateway_creation_started_at')->update(['status'=>'cancelled','updated_at'=>now()]);
  },3);
  return back()->with('success','Commission selected for future orders without a paid subscription. Existing paid benefits remain until expiry.');
 }
 public function pay(int $id, \App\Services\SubscriptionPaymentService $service){$sub=$service->start($this->owner(),$id);return view('management.pages.subscription-payment',compact('sub'));}
 public function verify(Request $r,int $id,\App\Services\SubscriptionPaymentService $service){$shop=$this->owner();$d=$r->validate(['razorpay_order_id'=>'required|string|max:100','razorpay_payment_id'=>'required|string|max:100','razorpay_signature'=>'required|string|size:64']);$sub=DB::table('shop_subscriptions')->where('shop_id',$shop->id)->where('id',$id)->first();abort_unless($sub && $sub->gateway_order_id && $sub->gateway_order_id===$d['razorpay_order_id'] && hash_equals(hash_hmac('sha256',$sub->gateway_order_id.'|'.$d['razorpay_payment_id'],config('razorpay.secret')),$d['razorpay_signature']),403);$service->capture($sub,$d['razorpay_payment_id']);return redirect()->route('vendor.billing.index')->with('success','Subscription payment verified.');}
}
