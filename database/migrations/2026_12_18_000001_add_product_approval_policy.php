<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('shops', fn(Blueprint $t) => $t->boolean('products_require_approval')->default(false));
  Schema::table('products', fn(Blueprint $t) => $t->text('approval_note')->nullable());
 }
 public function down(): void {
  Schema::table('products', fn(Blueprint $t) => $t->dropColumn('approval_note'));
  Schema::table('shops', fn(Blueprint $t) => $t->dropColumn('products_require_approval'));
 }
};
