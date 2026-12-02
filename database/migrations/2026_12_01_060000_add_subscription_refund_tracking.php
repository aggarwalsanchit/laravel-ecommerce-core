<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shop_subscriptions',function(Blueprint $t){$t->unsignedBigInteger('refunded_paise')->default(0);$t->timestamp('refund_checked_at')->nullable();}); Schema::create('subscription_refund_records',function(Blueprint $t){$t->id();$t->foreignId('shop_subscription_id')->constrained('shop_subscriptions')->restrictOnDelete();$t->string('gateway_refund_id')->unique();$t->unsignedBigInteger('amount_paise');$t->string('status',20);$t->timestamps();}); }
 public function down(): void {Schema::dropIfExists('subscription_refund_records');Schema::table('shop_subscriptions',fn(Blueprint $t)=>$t->dropColumn(['refunded_paise','refund_checked_at']));}
};
