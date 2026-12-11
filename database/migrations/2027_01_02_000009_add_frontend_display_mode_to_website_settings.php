<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('website_settings', function (Blueprint $table) {
            $table->string('frontend_display_mode', 20)->default('laravel');
        });
    }
    public function down(): void {
        Schema::table('website_settings', fn (Blueprint $table) => $table->dropColumn('frontend_display_mode'));
    }
};
