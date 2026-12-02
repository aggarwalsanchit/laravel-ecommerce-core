<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('payment_refunds',function(Blueprint $t){$t->id();$t->foreignId('order_payment_id')->constrained('order_payments')->restrictOnDelete();$t->unsignedBigInteger('admin_id')->nullable();$t->uuid('request_key')->unique();$t->string('gateway_refund_id',100)->nullable()->unique();$t->unsignedBigInteger('amount_paise');$t->string('status',24);$t->string('reason',500)->nullable();$t->timestamps();$t->index(['order_payment_id','status']);});}
 public function down():void {Schema::dropIfExists('payment_refunds');}
};
