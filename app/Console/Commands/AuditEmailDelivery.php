<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\NotificationTemplates;
class AuditEmailDelivery extends Command {
 protected $signature='notifications:audit-delivery';
 protected $description='Report email template registry, outbox health and interrupted deliveries without recipient data';
 public function handle():int {
  $events=NotificationTemplates::events();$this->info('Registered template keys: '.count($events));
  $unknown=DB::table('notification_templates')->whereNotIn('event',array_keys($events))->count();$this->line('Unregistered saved template keys: '.$unknown);
  $rows=DB::table('notification_email_deliveries')->select('kind','status')->selectRaw('COUNT(*) AS total')->groupBy('kind','status')->get();$this->table(['Kind','Status','Count'],$rows->map(fn($r)=>[$r->kind,$r->status,$r->total])->all());
  $stale=DB::table('notification_email_deliveries')->where('status','sending')->where('updated_at','<=',now()->subHour())->count();$failed=DB::table('notification_email_deliveries')->where('status','failed')->count();
  $this->line('Interrupted sending: '.$stale.'; failed: '.$failed);$this->warn('SMTP acceptance is not inbox delivery. Interrupted messages require manual review, not blind retries.');
  return $unknown||$stale||$failed?self::FAILURE:self::SUCCESS;
 }
}
