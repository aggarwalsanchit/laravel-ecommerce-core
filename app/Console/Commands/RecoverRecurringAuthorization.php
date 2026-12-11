<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;
class RecoverRecurringAuthorization extends Command {
 protected $signature='payments:recover-mandate {id} {gateway}';
 protected $description='Recover a known remote subscription after an uncertain creation response';
 public function handle(): int {
  if (!app(\App\Services\RazorpayService::class)->enabled()) { $this->error('Gateway disabled by configuration or release policy.'); return self::FAILURE; }
  $id=filter_var($this->argument('id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
  $gateway=$this->argument('gateway');
  if(!$id || !preg_match('/^sub_[A-Za-z0-9]+$/D',$gateway)){ $this->error('Invalid identifiers');return self::FAILURE; }
  $row=DB::table('recurring_mandates')->find($id);
  if(!$row || $row->gateway_id || $row->status!=='creating'){ $this->error('No unresolved creation intent');return self::FAILURE; }
  try {
   $api=new Api(config('razorpay.key'),config('razorpay.secret'));
   $sub=$api->subscription->fetch($gateway);
   $plan=$api->plan->fetch($sub['plan_id']);
   $notes=$sub['notes'];$item=$plan['item'];
   if($sub['id']!==$gateway || (string)($notes['local_mandate_id']??'')!==(string)$id || $sub['status']!=='created' || (int)$sub['quantity']!==1 || $plan['period']!==$row->cycle || (int)$plan['interval']!==1 || (int)$item['amount']!==(int)$row->amount_paise || $item['currency']!=='INR') throw new \RuntimeException('Mismatch');
   if(!$this->confirm('Attach verified remote mandate to local creation intent?'))return self::FAILURE;
   $changed=DB::table('recurring_mandates')->where('id',$id)->whereNull('gateway_id')->where('status','creating')->update(['gateway_id'=>$gateway,'status'=>'created','updated_at'=>now()]);
   if($changed!==1)throw new \RuntimeException('Concurrent change');
   $this->info('Recovered. Vendor can resume authorization using the same plan and cycle.');return self::SUCCESS;
  } catch(\Throwable $e){$this->error('Recovery failed; verify gateway record and local intent. No automatic retry.');return self::FAILURE;}
 }
}
