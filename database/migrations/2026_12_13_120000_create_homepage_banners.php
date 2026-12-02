<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('homepage_banners',function(Blueprint $t){$t->id();$t->string('title',150);$t->string('subtitle',255)->nullable();$t->string('desktop_image');$t->string('mobile_image')->nullable();$t->string('alt_text',200);$t->string('button_text',80)->nullable();$t->string('destination',500)->nullable();$t->boolean('is_active')->default(false);$t->unsignedInteger('sort_order')->default(0);$t->timestamp('starts_at')->nullable();$t->timestamp('ends_at')->nullable();$t->timestamps();$t->index(['is_active','sort_order']);}); }
 public function down(): void {Schema::dropIfExists('homepage_banners');}
};
