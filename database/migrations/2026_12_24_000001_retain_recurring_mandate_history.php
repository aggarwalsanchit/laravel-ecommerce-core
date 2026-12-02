<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::table('recurring_mandates',fn(Blueprint $t)=>$t->index('shop_id','recurring_mandates_shop_lookup'));
  Schema::table('recurring_mandates',fn(Blueprint $t)=>$t->dropUnique('recurring_mandates_shop_id_unique'));
  Schema::table('shop_subscriptions',fn(Blueprint $t)=>$t->timestamp('gateway_creation_started_at')->nullable());
 }
 public function down():void {
  if(DB::table('recurring_mandates')->select('shop_id')->groupBy('shop_id')->havingRaw('COUNT(*) > 1')->exists())throw new RuntimeException('Mandate history must be preserved; restore a database backup to roll back.');
  Schema::table('recurring_mandates',fn(Blueprint $t)=>$t->unique('shop_id'));
  Schema::table('recurring_mandates',fn(Blueprint $t)=>$t->dropIndex('recurring_mandates_shop_lookup'));
  Schema::table('shop_subscriptions',fn(Blueprint $t)=>$t->dropColumn('gateway_creation_started_at'));
 }
};
