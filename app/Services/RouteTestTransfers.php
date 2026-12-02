<?php
namespace App\Services;
use App\Models\{Order,OrderPayment};
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\{DB,Http};
use Illuminate\Support\Str;
/** Test-key only. This does not authorize actual bank disbursements. */
class RouteTestTransfers {
 public function enabled():bool {return config('settlements.route_test_enabled') && app()->environment(['local','testing']) && str_starts_with((string)config('razorpay.key'),'rzp_test_') && filled(config('razorpay.secret'));}
 private function key():string {return hash('sha256',(string)config('razorpay.key'));}
 private function request(){abort_unless($this->enabled(),403,'Route test integration disabled.');return Http::withBasicAuth(config('razorpay.key'),config('razorpay.secret'))->acceptJson()->asJson()->connectTimeout(5)->timeout(20)->baseUrl('https://api.razorpay.com');}
 public function bind(int $shopId,string $account):void {
  abort_unless(preg_match('/^acc_[A-Za-z0-9]+$/D',$account),422);$r=$this->request()->get('/v2/accounts/'.$account)->throw()->json();abort_unless(($r['id']??null)===$account && ($r['type']??null)==='route',409,'Linked account mismatch.');
  DB::transaction(function()use($shopId,$account){$shop=Shop::lockForUpdate()->findOrFail($shopId);abort_unless($shop->isThirdParty() && $shop->isVerified(),409);abort_if(DB::table('route_test_transfers')->where('shop_id',$shopId)->exists(),409,'Cannot change a test linked account after transfer records exist.');DB::table('route_test_accounts')->updateOrInsert(['shop_id'=>$shopId],['account_id'=>$account,'key_fingerprint'=>$this->key(),'created_at'=>now(),'updated_at'=>now()]);});
 }
 public function submit(Order $order,int $admin):void {
  abort_unless($this->enabled(),403);
  $id=DB::transaction(function()use($order,$admin){$o=Order::lockForUpdate()->findOrFail($order->id);$shop=Shop::lockForUpdate()->findOrFail($o->shop_id);$ledger=app(SettlementLedger::class);$row=$ledger->query()->where('o.id',$o->id)->first();abort_unless($row && $ledger->state($row)==='Eligible for review' && !$row->simulation_reference && !$row->route_reference && (int)$row->seller_paise>0,409,'Order not eligible or already recorded.');
   $bank=$shop->bankInfo()->first();abort_unless($bank && filled($bank->account_number) && filled($bank->ifsc_code) && filled($bank->account_holder_name) && $shop->documents()->whereIn('document_type',['cancelled_cheque','bank_statement'])->where('verification_status','verified')->exists(),422,'Bank profile and reviewed proof required.');
   $account=DB::table('route_test_accounts')->where('shop_id',$shop->id)->first();abort_unless($account && hash_equals($account->key_fingerprint,$this->key()),409,'Test linked account not mapped for this key.');$p=$o->payments()->sole();$pid=$p->display_transaction_id;abort_unless($p->payment_method==='razorpay' && $p->status==='completed' && $pid && preg_match('/^pay_[A-Za-z0-9]+$/D',$pid),409,'Route requires a captured Razorpay payment. COD excluded.');
   return DB::table('route_test_transfers')->insertGetId(['order_id'=>$o->id,'shop_id'=>$shop->id,'reference'=>(string)Str::uuid(),'payment_id'=>$pid,'account_id'=>$account->account_id,'key_fingerprint'=>$this->key(),'amount_paise'=>$row->seller_paise,'status'=>'submitting','admin_id'=>$admin,'created_at'=>now(),'updated_at'=>now()]);
  },3);
  $t=DB::table('route_test_transfers')->find($id);
  try {
   $r=$this->request()->get('/v1/payments/'.$t->payment_id)->throw()->json();$p=OrderPayment::where('order_id',$t->order_id)->sole();$expected=$p->shared_gateway_payment_id?(int)DB::table('checkout_payment_attempts')->where('id',$p->checkout_attempt_id)->value('amount_paise'):(int)round((float)$p->amount*100);
   abort_unless(($r['id']??null)===$t->payment_id && ($r['order_id']??null)===$p->gateway_reference && ($r['currency']??null)==='INR' && ($r['status']??null)==='captured' && (int)($r['amount']??-1)===$expected && (int)($r['amount_refunded']??-1)===0,409,'Payment not eligible at provider.');
   // An uncertain request is never automatically resubmitted. Reconcile by notes reference.
   $response=$this->request()->post('/v1/payments/'.$t->payment_id.'/transfers',['transfers'=>[['account'=>$t->account_id,'amount'=>(int)$t->amount_paise,'currency'=>'INR','notes'=>['marketplace_test_reference'=>$t->reference],'on_hold'=>true]]])->throw()->json();
   $items=$response['items']??[];abort_unless(count($items)===1,409);$this->record($t,$items[0]);
  }catch(\Throwable $e){report($e);DB::table('route_test_transfers')->where('id',$id)->where('status','submitting')->update(['status'=>'unknown','updated_at'=>now()]);throw $e;}
 }
 private function record(object $t,array $r):void {
  abort_unless(($r['source']??null)===$t->payment_id && ($r['recipient']??null)===$t->account_id && ($r['currency']??null)==='INR' && (int)($r['amount']??-1)===(int)$t->amount_paise && ($r['notes']['marketplace_test_reference']??null)===$t->reference && preg_match('/^trf_[A-Za-z0-9]+$/D',(string)($r['id']??'')) && (!$t->gateway_transfer_id || $t->gateway_transfer_id===$r['id']),409,'Transfer mismatch.');
  $status=(string)($r['status']??'unknown');if(!in_array($status,['pending','processed','failed','reversed','partially_reversed','created'],true))$status='unknown';
  $settlement=(string)($r['settlement_status']??'unknown');if(!in_array($settlement,['pending','on_hold','settled'],true))$settlement='unknown';
  DB::table('route_test_transfers')->where('id',$t->id)->update(['gateway_transfer_id'=>$r['id'],'status'=>$status,'settlement_status'=>$settlement,'gateway_settlement_id'=>$r['recipient_settlement_id']??null,'updated_at'=>now()]);
  if($status==='processed')app(BusinessAlerts::class)->owner((int)$t->shop_id,'Route test transfer processed','A Razorpay test transfer was processed for order #'.$t->order_id.'. No actual bank payment was made.','route-test:'.$t->id);
 }
 public function sync(object $t):void {
  abort_unless($this->enabled() && hash_equals($t->key_fingerprint,$this->key()),403);
  if($t->gateway_transfer_id){$r=$this->request()->get('/v1/transfers/'.$t->gateway_transfer_id)->throw()->json();$this->record($t,$r);return;}
  // Read-only lookup; if not found, retain unknown rather than make another POST.
  $r=$this->request()->get('/v1/payments/'.$t->payment_id.'/transfers')->throw()->json();$matches=array_values(array_filter($r['items']??[],fn($x)=>($x['notes']['marketplace_test_reference']??null)===$t->reference));abort_if(count($matches)>1,409,'Duplicate transfers require review.');if($matches)$this->record($t,$matches[0]);
 }
}
