<?php
namespace Tests\Feature;
use App\Services\{EngagementRollup,EngagementReports};
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;
final class EngagementRollupTest extends TestCase {
 protected function setUp():void {
  parent::setUp();config(['database.default'=>'analytics_test_memory','database.connections.analytics_test_memory'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true]]);DB::purge('analytics_test_memory');
  Schema::create('product_engagement_events',function(Blueprint $t){$t->id();$t->unsignedBigInteger('shop_id');$t->unsignedBigInteger('product_id');$t->string('event');$t->string('platform')->nullable();$t->text('dimensions');$t->unsignedInteger('quantity')->nullable();$t->unsignedBigInteger('amount_paise')->nullable();$t->unsignedInteger('rating_score')->nullable();$t->string('journey_id')->nullable();$t->timestamp('created_at');$t->timestamp('aggregated_at')->nullable();});
  Schema::create('shop_daily_engagement',function(Blueprint $t){$t->id();$t->unsignedBigInteger('shop_id');$t->date('date');$t->string('dimension');$t->string('dimension_key');$t->text('dimension_label');$t->string('event');foreach(['event_count','quantity','quantity_events','amount_paise','amount_events','rating_sum','rating_events'] as $col)$t->unsignedBigInteger($col)->default(0);$t->unique(['shop_id','date','dimension','dimension_key','event'],'test_rollup_unique');});
 }
 private function event(int $shop,string $event,?string $journey='journey-1',?int $qty=null):int {return DB::table('product_engagement_events')->insertGetId(['shop_id'=>$shop,'product_id'=>10,'event'=>$event,'dimensions'=>json_encode(['product'=>['10: Shirt'],'category'=>['1: Clothes','1: Clothes']]),'journey_id'=>$journey,'quantity'=>$qty,'created_at'=>now()]);}
 public function test_backfill_is_idempotent_and_shop_scoped():void {
  $a=$this->event(1,'cart_add',null);$b=$this->event(1,'cart_add','journey-1',3);$c=$this->event(2,'cart_add','journey-2',5);$rollup=app(EngagementRollup::class);
  self::assertTrue($rollup->process($a));self::assertFalse($rollup->process($a));self::assertTrue($rollup->process($b));self::assertTrue($rollup->process($c));
  $r=app(EngagementReports::class)->rollups(today(),today()->addDay(),1)->where('dimension','category')->sole();self::assertSame(2,(int)$r->event_count);self::assertSame(3,(int)$r->quantity);self::assertSame(1,(int)$r->quantity_events);
 }
 public function test_funnel_is_ordered_deduplicated_and_shop_scoped():void {
  foreach(['view','view','cart_add','cart_add','order_line','order_line'] as $e)$this->event(1,$e);
  foreach(['cart_add','order_line','view'] as $e)$this->event(1,$e,'journey-2');
  $this->event(1,'view',null);foreach(['view','cart_add','order_line'] as $e)$this->event(2,$e,'journey-3');
  self::assertEquals(['view'=>2,'cart'=>1,'order'=>1],app(EngagementReports::class)->funnel(today(),today()->addDay(),1));
 }
}
