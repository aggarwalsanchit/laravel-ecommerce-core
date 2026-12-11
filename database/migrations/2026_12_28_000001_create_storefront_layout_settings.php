<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('storefront_layout_settings', function(Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('configuration');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('storefront_layout_settings'); }
};
