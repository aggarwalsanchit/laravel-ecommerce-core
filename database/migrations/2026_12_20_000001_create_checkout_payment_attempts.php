<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('checkout_payment_attempts',function(Blueprint $t){$t->uuid('id')->primary();$t->unsignedBigInteger('user_id')->nullable();$t->longText('payload');$t->unsignedBigInteger('amount_paise');$t->string('gateway_order_id',100)->nullable()->unique();$t->string('gateway_payment_id',100)->nullable()->unique();$t->string('status',32)->index();$t->unsignedBigInteger('order_id')->nullable();$t->timestamps();});}
 public function down():void {Schema::dropIfExists('checkout_payment_attempts');}
};
