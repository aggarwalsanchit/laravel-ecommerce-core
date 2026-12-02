<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('shop_profile_changes', function(Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->unsignedBigInteger('vendor_id');
            $table->string('section', 20);
            $table->string('status', 20)->default('pending');
            $table->longText('previous_values');
            $table->longText('proposed_values');
            $table->text('review_notes')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['shop_id','section','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('shop_profile_changes'); }
};
