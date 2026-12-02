<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('payment_billing_snapshots',function(Blueprint $t){$t->foreignId('order_id')->primary()->constrained('orders')->restrictOnDelete();$t->string('billing_model');$t->unsignedBigInteger('subscription_id')->nullable();$t->unsignedInteger('commission_rate');$t->unsignedBigInteger('commission_paise');$t->unsignedBigInteger('seller_paise');$t->boolean('requires_payout');$t->timestamp('created_at');});}
 public function down():void {Schema::dropIfExists('payment_billing_snapshots');}
};
