<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('route_test_accounts',function(Blueprint $t){$t->unsignedBigInteger('shop_id')->primary();$t->string('account_id',100)->unique();$t->string('key_fingerprint',64);$t->timestamps();});
  Schema::create('route_test_transfers',function(Blueprint $t){$t->id();$t->unsignedBigInteger('order_id')->unique();$t->unsignedBigInteger('shop_id')->index();$t->uuid('reference')->unique();$t->string('payment_id',100)->index();$t->string('account_id',100);$t->string('key_fingerprint',64);$t->unsignedBigInteger('amount_paise');$t->string('gateway_transfer_id',100)->nullable()->unique();$t->string('status',32)->index();$t->string('settlement_status',32)->nullable();$t->string('gateway_settlement_id',100)->nullable();$t->unsignedBigInteger('admin_id')->nullable();$t->timestamp('last_checked_at')->nullable();$t->timestamps();});
 }
 public function down():void {Schema::dropIfExists('route_test_transfers');Schema::dropIfExists('route_test_accounts');}
};
