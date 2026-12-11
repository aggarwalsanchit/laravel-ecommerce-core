<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class CheckRazorpaySetup extends Command {
 protected $signature='payments:check-razorpay';
 protected $description='Check Razorpay readiness without creating a payment or displaying secrets';
 public function handle():int {
  $checks=['Phase 1 test gateway policy'=>app(\App\Services\RazorpayService::class)->enabled(),'RAZORPAY_ENABLED'=>(bool)config('razorpay.enabled'),'Key ID configured'=>filled(config('razorpay.key')),'Key secret configured'=>filled(config('razorpay.secret')),'Webhook secret configured'=>filled(config('razorpay.webhook_secret')),'SDK installed'=>class_exists(\Razorpay\Api\Api::class),'PHP cURL'=>extension_loaded('curl')];
  try{$checks['Admin online payments enabled']=(bool)DB::table('payment_preferences')->where('id',1)->value('online_enabled');}catch(\Throwable $e){$checks['Payment preferences database']=false;}
  foreach($checks as $name=>$ok)$this->line(($ok?'PASS ':'FAIL ').$name);
  if(in_array(false,$checks,true))return self::FAILURE;
  try{(new \Razorpay\Api\Api(config('razorpay.key'),config('razorpay.secret')))->order->all(['count'=>1]);$this->info('PASS Read-only gateway connection');return self::SUCCESS;}catch(\Throwable $e){$this->error('FAIL Gateway connection. Check credentials, API connectivity and account status.');return self::FAILURE;}
 }
}
