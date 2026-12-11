<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('discounts',fn(Blueprint $t)=>$t->string('target_type',32)->default('all_products')->change());
  Schema::create('storefront_stock_alerts',function(Blueprint $t){$t->id();$t->foreignId('product_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('email');$t->timestamp('sent_at')->nullable();$t->timestamp('next_attempt_at')->nullable();$t->timestamps();$t->unique(['product_id','user_id']);$t->index(['sent_at','next_attempt_at']);});
 }
 public function down():void {Schema::dropIfExists('storefront_stock_alerts'); /* Keep widened target column to preserve brand discounts. */}
};
