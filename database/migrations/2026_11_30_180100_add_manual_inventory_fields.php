<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('checkout_inventory_movements',function(Blueprint $t){$t->unsignedBigInteger('order_id')->nullable()->change();$t->string('reason',255)->nullable();$t->string('actor_type',16)->nullable();$t->unsignedBigInteger('actor_id')->nullable();}); }
 public function down(): void { if(\Illuminate\Support\Facades\DB::table('checkout_inventory_movements')->whereNull('order_id')->exists()) throw new \RuntimeException('Manual movements exist; rollback would lose audit history.'); Schema::table('checkout_inventory_movements',function(Blueprint $t){$t->dropColumn(['reason','actor_type','actor_id']);$t->unsignedBigInteger('order_id')->nullable(false)->change();}); }
};
