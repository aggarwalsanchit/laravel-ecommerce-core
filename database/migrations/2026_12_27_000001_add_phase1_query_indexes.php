<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 private const INDEXES=[
  'orders'=>['p1_orders_shop_deleted_date'=>['shop_id','deleted_at','created_at'],'p1_orders_user_deleted_date'=>['user_id','deleted_at','created_at']],
  'order_payments'=>['p1_payments_currency_status_date'=>['currency','status','paid_at']],
  'products'=>['p1_products_shop_deleted_status'=>['shop_id','deleted_at','status','approval_status']],
  'product_tier_prices'=>['p1_tiers_product_variant_qty'=>['product_id','variant_id','min_quantity']],
  'request_audit_events'=>['p1_audit_type_date'=>['event_type','created_at'],'p1_audit_panel_shop_actor'=>['panel','shop_id','actor_id','id']],
 ];
 public function up():void {
  foreach(self::INDEXES as $table=>$indexes)foreach($indexes as $name=>$cols){
   $existing=Schema::getIndexes($table);$covered=false;
   foreach($existing as $index)if(array_slice($index['columns'],0,count($cols))===$cols){$covered=true;break;}
   if(!$covered)Schema::table($table,fn(Blueprint $t)=>$t->index($cols,$name));
  }
 }
 public function down():void {
  foreach(self::INDEXES as $table=>$indexes)foreach($indexes as $name=>$cols)if(Schema::hasIndex($table,$name))Schema::table($table,fn(Blueprint $t)=>$t->dropIndex($name));
 }
};
