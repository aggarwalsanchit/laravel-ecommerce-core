<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('shop_wholesale_contacts',function(Blueprint $t){$t->id();$t->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();$t->string('scope',24);$t->unsignedBigInteger('target_id')->default(0);$t->string('phone',16);$t->timestamps();$t->unique(['shop_id','scope','target_id'],'wholesale_scope_unique');}); }
 public function down(): void {Schema::dropIfExists('shop_wholesale_contacts');}
};
