<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('subscription_plans', function(Blueprint $t){
   $t->id(); $t->string('name',100); $t->unsignedBigInteger('monthly_paise'); $t->unsignedBigInteger('yearly_paise'); $t->unsignedSmallInteger('priority')->default(0); $t->boolean('active')->default(true); $t->timestamps();
  });
  Schema::create('shop_subscriptions', function(Blueprint $t){
   $t->id(); $t->foreignId('shop_id')->constrained('shops')->restrictOnDelete(); $t->foreignId('subscription_plan_id')->constrained()->restrictOnDelete(); $t->string('plan_name',100); $t->string('cycle',10); $t->unsignedBigInteger('amount_paise'); $t->unsignedSmallInteger('priority'); $t->string('status',20)->default('pending'); $t->timestamp('starts_at')->nullable(); $t->timestamp('ends_at')->nullable(); $t->string('payment_reference')->nullable()->unique(); $t->timestamps(); $t->index(['shop_id','status','ends_at']);
  });
 }
 public function down(): void { Schema::dropIfExists('shop_subscriptions'); Schema::dropIfExists('subscription_plans'); }
};
