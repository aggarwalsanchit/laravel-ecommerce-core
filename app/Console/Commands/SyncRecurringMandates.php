<?php
namespace App\Console\Commands;
use App\Services\RecurringSubscriptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class SyncRecurringMandates extends Command {
 protected $signature='payments:sync-recurring {id? : Local mandate ID}';
 protected $description='Synchronize Razorpay mandate status without granting paid entitlement';
 public function handle(RecurringSubscriptionService $service): int {
  $query=DB::table('recurring_mandates')->whereNotNull('gateway_id');
  if($this->argument('id')!==null){$id=filter_var($this->argument('id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id){$this->error('Invalid mandate ID');return self::FAILURE;}$query->where('id',$id);}
  else {$query->whereNotIn('status',['cancelled','completed','expired']);}
  $failed=0;$count=0;
  $query->chunkById(50,function($rows)use($service,&$failed,&$count){foreach($rows as $row){try{$status=$service->syncStatus($row);$this->line("Mandate {$row->id}: {$status}");$count++;}catch(\Throwable $e){$failed++;$this->error("Mandate {$row->id}: synchronization failed; investigate gateway status.");}}});
  $this->info("Synchronized: {$count}; failed: {$failed}");return $failed?self::FAILURE:self::SUCCESS;
 }
}
