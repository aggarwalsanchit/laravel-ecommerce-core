<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('shop_documents', function(Blueprint $table) { $table->string('verification_status', 20)->default('pending'); $table->timestamp('reviewed_at')->nullable(); $table->unsignedBigInteger('reviewed_by')->nullable(); $table->text('review_notes')->nullable(); }); }
 public function down(): void { Schema::table('shop_documents', fn(Blueprint $table) => $table->dropColumn(['verification_status','reviewed_at','reviewed_by','review_notes'])); }
};
