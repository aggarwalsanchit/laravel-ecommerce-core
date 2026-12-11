<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('storefront_product_designs',function(Blueprint $table){$table->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();$table->json('configuration');$table->timestamps();});}
 public function down(): void {Schema::dropIfExists('storefront_product_designs');}
};
