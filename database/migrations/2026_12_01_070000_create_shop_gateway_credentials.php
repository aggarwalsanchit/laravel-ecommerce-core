<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('shop_gateway_credentials',function(Blueprint $t){$t->id();$t->unsignedBigInteger('shop_id')->unique();$t->string('key_id',100);$t->text('encrypted_secret');$t->string('status',20)->default('pending');$t->timestamp('tested_at')->nullable();$t->timestamps();}); Schema::create('shop_gateway_audit',function(Blueprint $t){$t->id();$t->unsignedBigInteger('shop_id')->index();$t->string('actor_type',20);$t->unsignedBigInteger('actor_id');$t->string('action',40);$t->timestamp('created_at');});}
 public function down():void {Schema::dropIfExists('shop_gateway_audit');Schema::dropIfExists('shop_gateway_credentials');}
};
