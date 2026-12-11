<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('product_slug_aliases', function (Blueprint $table) {
            $table->string('slug')->primary();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
        });
    }
    public function down(): void { Schema::dropIfExists('product_slug_aliases'); }
};
