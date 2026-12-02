<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('checkout_inventory_movements',function(Blueprint $t){$t->id();$t->unsignedBigInteger('shop_id')->index();$t->unsignedBigInteger('product_id')->index();$t->unsignedBigInteger('variant_id')->nullable();$t->unsignedBigInteger('order_id')->index();$t->integer('quantity_delta');$t->unsignedBigInteger('stock_before');$t->unsignedBigInteger('stock_after');$t->timestamp('created_at');}); }
 public function down(): void {Schema::dropIfExists('checkout_inventory_movements');}
};
