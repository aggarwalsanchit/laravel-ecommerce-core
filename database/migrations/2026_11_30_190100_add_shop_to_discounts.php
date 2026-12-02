<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('discounts',fn(Blueprint $t)=>$t->unsignedBigInteger('shop_id')->nullable()->index()); }
 public function down(): void { Schema::table('discounts',function(Blueprint $t){$t->dropIndex(['shop_id']);$t->dropColumn('shop_id');}); }
};
