<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  foreach(['storefront_stock_alerts'=>'user_id','storefront_guest_stock_alerts'=>'email'] as $table=>$identity){
   Schema::table($table,function(Blueprint $t)use($identity,$table){$t->unsignedBigInteger('variant_key')->default(0);$t->unique(['product_id',$identity,'variant_key'],$table.'_variant_unique');});
   Schema::table($table,fn(Blueprint $t)=>$t->dropUnique(['product_id',$identity]));
  }
 }
 public function down():void {
  foreach(['storefront_stock_alerts','storefront_guest_stock_alerts'] as $table){
   if(DB::table($table)->where('variant_key','!=',0)->exists())throw new RuntimeException('Variant subscriptions exist; preserve them before rollback.');
  }
  foreach(['storefront_stock_alerts'=>'user_id','storefront_guest_stock_alerts'=>'email'] as $table=>$identity){
   Schema::table($table,fn(Blueprint $t)=>$t->unique(['product_id',$identity]));
   Schema::table($table,function(Blueprint $t)use($table){$t->dropUnique($table.'_variant_unique');$t->dropColumn('variant_key');});
  }
 }
};
