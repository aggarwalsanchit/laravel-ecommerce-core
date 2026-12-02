<?php
namespace App\Console\Commands;
use App\Services\EngagementRollup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class AggregateEngagement extends Command {
 protected $signature='analytics:aggregate {--limit=2000 : Maximum events to process}';
 protected $description='Build shop-scoped daily engagement from unprocessed historical and new events without changing legacy counters';
 public function handle(EngagementRollup $rollup):int {
  $limit=filter_var($this->option('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($limit===false){$this->error('Limit must be 1–100000.');return self::FAILURE;}
  $processed=0;$failed=0;$seen=0;
  DB::table('product_engagement_events')->whereNull('aggregated_at')->select('id')->chunkById(min(200,$limit),function($rows)use($rollup,$limit,&$processed,&$failed,&$seen){foreach($rows as $row){if($seen++ >= $limit)return false;try{if($rollup->process($row->id))$processed++;}catch(\Throwable $e){report($e);$this->error('Event '.$row->id.' could not be aggregated.');$failed++;}}return $seen<$limit;});
  $this->info("Processed: $processed; failures: $failed; remaining: ".DB::table('product_engagement_events')->whereNull('aggregated_at')->count());return $failed?self::FAILURE:self::SUCCESS;
 }
}
