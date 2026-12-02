<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
class CheckRouteLinkedAccount extends Command {
 protected $signature='payments:check-route-account {account : Razorpay test linked account ID}';
 protected $description='Read-only test mode check of a Razorpay Route linked account (no payout or KYC approval)';
 public function handle():int {
  $account=(string)$this->argument('account');
  if(!app()->environment(['local','testing']) || !str_starts_with((string)config('razorpay.key'),'rzp_test_') || !preg_match('/^acc_[A-Za-z0-9]+$/D',$account) || !filled(config('razorpay.secret'))){$this->error('Requires local/testing, test keys and a valid linked account ID.');return self::FAILURE;}
  try{$r=Http::withBasicAuth(config('razorpay.key'),config('razorpay.secret'))->acceptJson()->connectTimeout(5)->timeout(15)->get('https://api.razorpay.com/v2/accounts/'.$account)->throw()->json();if(($r['id']??null)!==$account || ($r['type']??null)!=='route')throw new \RuntimeException('Account mismatch');$this->info('PASS Route test linked account accessible. This does not verify bank/KYC approval or settlement readiness.');return self::SUCCESS;}catch(\Throwable $e){$this->error('Unable to verify test linked account. Check Route access and account ID.');return self::FAILURE;}
 }
}
