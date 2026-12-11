<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('storefront_page_copy',function(Blueprint $table){
            $table->string('page',24)->primary();
            $table->json('overrides');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('storefront_page_copy'); }
};
