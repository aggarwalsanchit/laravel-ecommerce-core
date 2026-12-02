<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('website_settings', function(Blueprint $table) {
        $table->unsignedTinyInteger('media_upload_mb')->default(10);
        $table->unsignedTinyInteger('media_quality')->default(85);
        $table->unsignedSmallInteger('media_dimension')->default(4096);
    }); }
    public function down(): void { Schema::table('website_settings', fn(Blueprint $table) => $table->dropColumn(['media_upload_mb','media_quality','media_dimension'])); }
};
