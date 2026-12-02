<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 private const TABLES=['product_daily_analytics','brand_daily_analytics','category_analytics','color_analytics','size_analytics','attribute_analytics'];
 private const METRICS=['variant_selects','color_selects','size_selects','attribute_clicks','cart_qty_increases','cart_qty_decreases','cart_units_added','cart_units_removed','rating_updates'];
 public function up():void {
  Schema::table('product_engagement_events',function(Blueprint $t){
   $t->unsignedInteger('quantity')->nullable();$t->unsignedBigInteger('amount_paise')->nullable();$t->unsignedTinyInteger('rating_score')->nullable();$t->uuid('journey_id')->nullable();$t->timestamp('aggregated_at')->nullable();
   $t->index(['aggregated_at','id'],'engagement_rollup_pending');$t->index(['created_at','event'],'engagement_date_event');$t->index(['shop_id','product_id','journey_id','event','id'],'engagement_journey');
  });
  Schema::create('shop_daily_engagement',function(Blueprint $t){
   $t->id();$t->unsignedBigInteger('shop_id');$t->date('date');$t->string('dimension',16);$t->char('dimension_key',64);$t->text('dimension_label');$t->string('event',32);$t->unsignedBigInteger('event_count')->default(0);$t->unsignedBigInteger('quantity')->default(0);$t->unsignedBigInteger('quantity_events')->default(0);$t->unsignedBigInteger('amount_paise')->default(0);$t->unsignedBigInteger('amount_events')->default(0);$t->unsignedBigInteger('rating_sum')->default(0);$t->unsignedBigInteger('rating_events')->default(0);
   $t->unique(['shop_id','date','dimension','dimension_key','event'],'shop_engagement_daily_unique');$t->index(['dimension','date','shop_id'],'shop_engagement_report');
  });
  foreach(self::TABLES as $table)Schema::table($table,function(Blueprint $t)use($table){foreach(self::METRICS as $c)$t->unsignedBigInteger($c)->default(0);if($table!=='product_daily_analytics')$t->unsignedBigInteger('click_count')->default(0);if(!in_array($table,['product_daily_analytics','brand_daily_analytics'],true)){$t->unsignedBigInteger('review_count')->default(0);$t->decimal('avg_rating',3,2)->default(0);}});
 }
 public function down():void {
  foreach(self::TABLES as $table)Schema::table($table,function(Blueprint $t)use($table){$cols=self::METRICS;if($table!=='product_daily_analytics')$cols[]='click_count';if(!in_array($table,['product_daily_analytics','brand_daily_analytics'],true))$cols=array_merge($cols,['review_count','avg_rating']);$t->dropColumn($cols);});
  Schema::dropIfExists('shop_daily_engagement');Schema::table('product_engagement_events',function(Blueprint $t){foreach(['engagement_rollup_pending','engagement_date_event','engagement_journey'] as $i)$t->dropIndex($i);$t->dropColumn(['quantity','amount_paise','rating_score','journey_id','aggregated_at']);});
 }
};
