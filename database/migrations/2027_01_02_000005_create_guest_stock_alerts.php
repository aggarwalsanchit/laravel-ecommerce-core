<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('storefront_guest_stock_alerts', function(Blueprint $t){
   $t->id(); $t->foreignId('product_id')->constrained()->cascadeOnDelete();
   $t->string('email'); $t->timestamp('confirmed_at')->nullable(); $t->timestamp('confirmation_sent_at')->nullable();
   $t->timestamp('sent_at')->nullable(); $t->timestamp('next_attempt_at')->nullable(); $t->timestamps();
   $t->unique(['product_id','email']); $t->index(['sent_at','next_attempt_at']);
  });
 }
 public function down(): void { Schema::dropIfExists('storefront_guest_stock_alerts'); }
};
