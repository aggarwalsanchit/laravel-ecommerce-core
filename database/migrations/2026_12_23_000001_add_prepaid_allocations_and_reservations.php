<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('checkout_payment_attempts',function(Blueprint $t){$t->timestamp('expires_at')->nullable()->index();$t->timestamp('expired_at')->nullable();$t->timestamp('failure_email_sent_at')->nullable();$t->boolean('financial_review')->default(false);$t->timestamp('last_checked_at')->nullable()->index();$t->string('instrument',32)->nullable();});
  // Older unresolved attempts get an expiry window, but remote state is checked before releasing.
  \Illuminate\Support\Facades\DB::table('checkout_payment_attempts')->whereIn('status',['initializing','pending'])->whereNull('expires_at')->update(['expires_at'=>now()->addMinutes(20)]);
  Schema::table('order_payments',function(Blueprint $t){$t->uuid('checkout_attempt_id')->nullable()->index();$t->string('shared_gateway_payment_id',100)->nullable()->index();});
  Schema::create('checkout_stock_reservations',function(Blueprint $t){$t->id();$t->uuid('attempt_id')->index();$t->unsignedBigInteger('product_id');$t->unsignedBigInteger('variant_key')->default(0);$t->unsignedInteger('quantity');$t->timestamp('created_at');$t->unique(['attempt_id','product_id','variant_key'],'checkout_reservation_line_unique');$t->index(['product_id','variant_key'],'checkout_reserved_stock_index');});
 }
 public function down():void {Schema::dropIfExists('checkout_stock_reservations');Schema::table('order_payments',function(Blueprint $t){$t->dropIndex(['checkout_attempt_id']);$t->dropIndex(['shared_gateway_payment_id']);$t->dropColumn(['checkout_attempt_id','shared_gateway_payment_id']);});Schema::table('checkout_payment_attempts',function(Blueprint $t){$t->dropIndex(['expires_at']);$t->dropIndex(['last_checked_at']);$t->dropColumn(['expires_at','expired_at','failure_email_sent_at','financial_review','last_checked_at','instrument']);});}
};
