<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('cms_pages', function(Blueprint $table) {
 $table->id(); $table->string('title',150); $table->string('slug',150)->unique(); $table->longText('body'); $table->string('meta_description',255)->nullable(); $table->boolean('is_published')->default(false)->index(); $table->timestamps();
 }); }
 public function down(): void { Schema::dropIfExists('cms_pages'); }
};
