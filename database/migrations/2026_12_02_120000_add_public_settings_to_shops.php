<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('shops', function (Blueprint $table) {
            foreach (['social_facebook','social_instagram','social_youtube','seo_title'] as $field) $table->string($field)->nullable();
            $table->string('seo_description',320)->nullable();
        });
    }
    public function down(): void {
        Schema::table('shops', fn (Blueprint $table) => $table->dropColumn(['social_facebook','social_instagram','social_youtube','seo_title','seo_description']));
    }
};
