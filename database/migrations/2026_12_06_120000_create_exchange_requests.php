<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('shops',function(Blueprint $t){$t->boolean('exchanges_enabled')->default(false);$t->unsignedSmallInteger('exchange_days')->default(7);});
  Schema::table('products',function(Blueprint $t){$t->boolean('exchange_eligible')->default(true);});
  Schema::create('exchange_requests',function(Blueprint $t){$t->id();$t->foreignId('order_id')->constrained()->restrictOnDelete();$t->foreignId('order_item_id')->unique()->constrained()->restrictOnDelete();$t->foreignId('shop_id')->constrained()->restrictOnDelete();$t->unsignedBigInteger('replacement_product_id');$t->unsignedBigInteger('replacement_variant_id')->nullable();$t->string('replacement_name');$t->unsignedInteger('quantity');$t->unsignedBigInteger('credit_paise');$t->unsignedBigInteger('replacement_paise');$t->unsignedBigInteger('difference_paise');$t->string('status')->default('requested');$t->string('reason',500);$t->timestamps();$t->index(['shop_id','status']);});
  Schema::create('exchange_status_history',function(Blueprint $t){$t->id();$t->foreignId('exchange_request_id')->constrained()->cascadeOnDelete();$t->string('status');$t->string('actor_type');$t->timestamps();});
 }
 public function down():void {Schema::dropIfExists('exchange_status_history');Schema::dropIfExists('exchange_requests');Schema::table('products',fn(Blueprint $t)=>$t->dropColumn('exchange_eligible'));Schema::table('shops',fn(Blueprint $t)=>$t->dropColumn(['exchanges_enabled','exchange_days']));}
};
