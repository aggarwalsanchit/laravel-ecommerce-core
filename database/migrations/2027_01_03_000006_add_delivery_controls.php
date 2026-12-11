<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('products',fn(Blueprint $t)=>$t->unsignedSmallInteger('preparation_days')->default(0));
  Schema::table('shops',fn(Blueprint $t)=>$t->boolean('vendor_delivery_enabled')->default(false));
  Schema::create('storefront_vendor_delivery_policies',function(Blueprint $t){
   $t->id(); $t->unsignedBigInteger('shop_id'); $t->string('pattern',20); $t->boolean('serviceable')->default(true); $t->unsignedSmallInteger('min_days'); $t->unsignedSmallInteger('max_days'); $t->timestamps(); $t->unique(['shop_id','pattern']);
  });
 }
 public function down(): void {
  Schema::dropIfExists('storefront_vendor_delivery_policies');
  Schema::table('shops',fn(Blueprint $t)=>$t->dropColumn('vendor_delivery_enabled'));
  Schema::table('products',fn(Blueprint $t)=>$t->dropColumn('preparation_days'));
 }
};
