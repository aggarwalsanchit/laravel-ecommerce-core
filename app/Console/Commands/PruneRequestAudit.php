<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class PruneRequestAudit extends Command {
 protected $signature='audit:prune-reads {--days=90 : Minimum age of ordinary read records} {--limit=10000 : Maximum records per run} {--execute : Actually delete matching ordinary read records}';
 protected $description='Preview or prune old ordinary read audit events; preserve write and security records';
 public function handle():int {
  $days=filter_var($this->option('days'),FILTER_VALIDATE_INT,['options'=>['min_range'=>30,'max_range'=>3650]]);
  $limit=filter_var($this->option('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>50000]]);
  if($days===false || $limit===false){$this->error('Use days 30–3650 and limit 1–50000.');return self::FAILURE;}
  $cutoff=now()->subDays($days);$base=DB::table('request_audit_events')->where('event_type','read')->whereBetween('status',[200,399])->where('created_at','<',$cutoff);
  if(!$this->option('execute')){$this->info('Preview only. Matching rows: '.(clone $base)->count());return self::SUCCESS;}
  $deleted=0;
  while($deleted<$limit){$ids=(clone $base)->orderBy('id')->limit(min(500,$limit-$deleted))->pluck('id');if($ids->isEmpty())break;$n=(clone $base)->whereIn('id',$ids)->delete();if(!$n)break;$deleted+=$n;}
  $this->info('Deleted '.$deleted.' ordinary read audit records.');return self::SUCCESS;
 }
}
