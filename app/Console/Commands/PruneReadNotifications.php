<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class PruneReadNotifications extends Command {
 protected $signature='notifications:prune-read {--days= : Retention in days}';
 protected $description='Remove old read notifications only';
 public function handle():int {
  $days=filter_var($this->option('days') ?? config('notification_retention.days',180),FILTER_VALIDATE_INT,['options'=>['min_range'=>30,'max_range'=>3650]]);
  if($days===false){$this->error('Retention must be 30–3650 days.');return self::FAILURE;}
  $cutoff=now()->subDays($days);$count=0;
  do {$ids=DB::table('notifications')->where('read_at','<',$cutoff)->where('created_at','<',$cutoff)->orderBy('id')->limit(500)->pluck('id');if($ids->isEmpty())break;$count+=DB::table('notifications')->whereIn('id',$ids)->where('read_at','<',$cutoff)->where('created_at','<',$cutoff)->delete();}while(true);
  $this->info("Removed {$count} read notifications.");return self::SUCCESS;
 }
}
