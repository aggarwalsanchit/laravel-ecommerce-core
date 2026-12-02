<?php
namespace App\Console\Commands;
use App\Services\RouteTestTransfers;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class ReconcileRouteTestTransfers extends Command {
 protected $signature='payments:reconcile-route-test {--limit=25}';
 protected $description='Read-only reconciliation of Route test transfers; never resubmits an uncertain transfer';
 public function handle(RouteTestTransfers $s):int {if(!$s->enabled())return self::SUCCESS;$failed=false;foreach(DB::table('route_test_transfers')->orderBy('last_checked_at')->orderBy('id')->limit(max(1,min(100,(int)$this->option('limit'))))->get() as $t){try{$s->sync($t);}catch(\Throwable $e){report($e);$failed=true;$this->warn('Review test transfer '.$t->reference);}finally{DB::table('route_test_transfers')->where('id',$t->id)->update(['last_checked_at'=>now()]);}}return $failed?self::FAILURE:self::SUCCESS;}
}
