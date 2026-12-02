<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('recurring_mandates',function(Blueprint $t){$t->id();$t->foreignId('shop_id')->unique()->constrained('shops')->restrictOnDelete();$t->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();$t->string('plan_name');$t->string('cycle',10);$t->unsignedBigInteger('amount_paise');$t->unsignedSmallInteger('priority');$t->string('gateway_id')->nullable()->unique();$t->string('status')->default('creating');$t->timestamps();}); }
 public function down(): void {Schema::dropIfExists('recurring_mandates');}
};
