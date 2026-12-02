<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\PrepaidCheckout;
class ReconcilePrepaidCheckout extends Command {
 protected $signature='payments:reconcile-prepaid {--attempt= : Checkout attempt UUID} {--limit=50}';
 protected $description='Recheck prepaid payments, release expired holds and flag late captures';
 public function handle(PrepaidCheckout $service):int {
  $limit=max(1,min(200,(int)$this->option('limit')));$query=DB::table('checkout_payment_attempts')->where(function($q){$q->whereIn('status',['initializing','pending','captured','review'])->orWhere(fn($q)=>$q->where('status','expired')->where('expired_at','>=',now()->subDays(30)))->orWhere(fn($q)=>$q->where('status','completed')->where('created_at','>=',now()->subDays(30))->whereExists(fn($p)=>$p->selectRaw('1')->from('order_payments')->whereColumn('order_payments.checkout_attempt_id','checkout_payment_attempts.id')->whereNotNull('shared_gateway_payment_id')));});
  if($id=$this->option('attempt'))$query->where('id',$id);
  $failed=false;
  foreach($query->orderBy('last_checked_at')->orderBy('created_at')->limit($limit)->get() as $a){try{$service->recheck($a);}catch(\Throwable $e){report($e);$this->warn('Review required: '.$a->id);$failed=true;}finally{DB::table('checkout_payment_attempts')->where('id',$a->id)->update(['last_checked_at'=>now()]);}}
  return $failed?1:0;
 }
}
