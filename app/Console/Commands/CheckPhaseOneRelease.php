<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Schema};
class CheckPhaseOneRelease extends Command {
 protected $signature='app:check-phase1 {--send-test= : Send one email to this address to test the configured mailer}';
 protected $description='Readiness checks for email, PDF, database, and known payment release blockers';
 public function handle():int {
  $mailer=config('mail.default');
  $checks=['APP_KEY present'=>filled(config('app.key')),'Production debug disabled'=>!app()->isProduction()||!config('app.debug'),'Production HTTPS URL'=>!app()->isProduction()||str_starts_with((string)config('app.url'),'https://'),'Mail transport configured for environment'=>!app()->isProduction()||!in_array($mailer,['log','array','null'],true),'Notification email enabled'=>(bool)config('order_notifications.email_enabled'),'Guest order email enabled'=>(bool)config('order_notifications.guest_email_enabled'),'PDF library installed'=>class_exists(\Dompdf\Dompdf::class),'PDF email attachment enabled'=>(bool)config('order_notifications.attach_pdf'),'Required PDO MySQL driver'=>extension_loaded('pdo_mysql'),'Production simulations disabled'=>!app()->isProduction()||!config('settlements.simulation_enabled')];
  try {DB::connection()->getPdo();$checks['Database connection']=true;foreach(['map_provider','map_daily_limit','show_detail_delivery','show_detail_return','show_delivery_pin','show_detail_payment_methods'] as $column)$checks['Website settings column '.$column]=Schema::hasColumn('website_settings',$column);$checks['Map usage table']=Schema::hasTable('map_lookup_usage');foreach(['notification_templates','notification_email_deliveries','password_reset_tokens','vendor_password_reset_tokens','checkout_payment_attempts','settlement_simulations','checkout_stock_reservations','route_test_accounts','route_test_transfers'] as $t)$checks['Table '.$t]=Schema::hasTable($t);}catch(\Throwable $e){$checks['Database connection']=false;}
  if($email=$this->option('send-test')){try{if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException();\App\Services\TransactionalMail::send($email,'customer_verify','Mail transport test','This is a test message. No account or payment was changed.');$checks['Test message accepted by mail transport']=true;}catch(\Throwable $e){$checks['Test message accepted by mail transport']=false;}}
  foreach($checks as $label=>$pass)$this->line(($pass?'PASS ':'FAIL ').$label);
  $this->warn('Verify actual inbox delivery, PDF rendering, migrations, webhooks and all browser workflows on staging.');
  $this->warn('Open release blockers: live linked-account payouts, shared-payment refund and dispute allocation (Phase 2), provider reconciliation and runtime/concurrency tests. Multi-shop checkout is test-only.');
  if(config('razorpay.enabled') && !app(\App\Services\RazorpayService::class)->enabled()){$this->error('Gateway credentials or Phase 1 test-only release policy failed.');return self::FAILURE;}
  if(app()->isProduction() && !config('release.hosted_demo')){$this->error('Phase 1 production hosting is restricted to explicitly configured portfolio demos.');return self::FAILURE;}
  return in_array(false,$checks,true)?self::FAILURE:self::SUCCESS;
 }
}
