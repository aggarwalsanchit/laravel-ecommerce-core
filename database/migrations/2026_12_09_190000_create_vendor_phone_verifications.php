<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('vendor_phone_daily_usage', function (Blueprint $table) {
            $table->date('usage_date')->primary();
            $table->unsignedInteger('attempts')->default(0);
        });
        Schema::create('vendor_phone_verifications', function (Blueprint $table) {
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->primary('shop_id');
            $table->string('phone_digest', 64);
            $table->timestamp('verified_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('vendor_phone_verifications');
        Schema::dropIfExists('vendor_phone_daily_usage');
    }
};
