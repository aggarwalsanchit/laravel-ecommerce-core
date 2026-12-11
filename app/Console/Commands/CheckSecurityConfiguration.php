<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
class CheckSecurityConfiguration extends Command {
 protected $signature='app:check-security';
 protected $description='Check deployment security settings (does not scan dependencies or prove authorization)';
 public function handle():int {
  $production=app()->isProduction();
  $checks=[
   'Application encryption key configured'=>filled(config('app.key')),
   'Production debug disabled'=>!$production || !config('app.debug'),
   'Production application URL HTTPS'=>!$production || str_starts_with((string)config('app.url'),'https://'),
   'Session HTTP-only cookie'=>config('session.http_only')===true,
   'Session encryption'=>config('session.encrypt')===true,
   'Production secure cookie'=>!$production || config('session.secure')===true,
   'SameSite cookie Lax or Strict'=>in_array(config('session.same_site'),['lax','strict'],true),
   'Production shared persistent session storage'=>!$production || in_array(config('session.driver'),['database','redis'],true),
   'Production shared lock-capable cache'=>!$production || in_array(config('cache.default'),['database','redis'],true),
   'Production queued background jobs'=>!$production || in_array(config('queue.default'),['database','redis'],true),
  ];
  foreach($checks as $label=>$pass)$this->line(($pass?'PASS ':'FAIL ').$label);
  $this->warn('Run composer audit --locked and browser/database authorization tests separately.');
  return in_array(false,$checks,true)?self::FAILURE:self::SUCCESS;
 }
}
