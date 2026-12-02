<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('homepage_features',function(Blueprint $t){$t->id();$t->string('kind',20);$t->unsignedBigInteger('target_id');$t->unsignedInteger('sort_order')->default(0);$t->unique(['kind','target_id']);$t->index(['kind','sort_order']);$t->timestamps();});}
 public function down(): void {Schema::dropIfExists('homepage_features');}
};
