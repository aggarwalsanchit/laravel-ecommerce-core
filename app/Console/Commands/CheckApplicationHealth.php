<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Schema};
class CheckApplicationHealth extends Command {
 protected $signature='app:check-health';
 protected $description='Read-only local application readiness checks';
 public function handle(): int {
  $checks=['Application key configured'=>filled(config('app.key')), 'Production debug disabled'=>!app()->isProduction() || !config('app.debug'), 'Storage writable'=>is_writable(storage_path()), 'Bootstrap cache writable'=>is_writable(base_path('bootstrap/cache')), 'Panel loader JS present'=>is_file(public_path('adminpanel/assets/js/panel-loader.js')), 'Panel loader CSS present'=>is_file(public_path('adminpanel/assets/css/panel-loader.css'))];
  try { DB::connection()->getPdo(); $checks['Database connection']=true; foreach(['migrations','products','orders','homepage_sections','notification_email_deliveries'] as $table) $checks['Table '.$table]=Schema::hasTable($table); } catch(\Throwable $e){$checks['Database/schema check']=false;}
  foreach($checks as $name=>$ok) $this->line(($ok?'PASS ':'FAIL ').$name);
  return in_array(false,$checks,true)?self::FAILURE:self::SUCCESS;
 }
}
