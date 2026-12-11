<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('website_settings', function (Blueprint $table) {
            $table->boolean('show_detail_ratings')->default(false);
            $table->boolean('show_detail_cart_activity')->default(false);
            $table->string('detail_cart_activity_mode', 12)->default('actual');
        });
    }
    public function down(): void {
        Schema::table('website_settings', fn (Blueprint $table) => $table->dropColumn(['show_detail_ratings','show_detail_cart_activity','detail_cart_activity_mode']));
    }
};
