<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('guest_checkouts',function(Blueprint $t){$t->uuid('token')->primary();$t->string('secret_hash',64)->unique();$t->timestamp('created_at');});
 Schema::create('guest_checkout_orders',function(Blueprint $t){$t->uuid('token');$t->foreign('token')->references('token')->on('guest_checkouts')->cascadeOnDelete();$t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();});
 }
 public function down():void {Schema::dropIfExists('guest_checkout_orders');Schema::dropIfExists('guest_checkouts');}
};
