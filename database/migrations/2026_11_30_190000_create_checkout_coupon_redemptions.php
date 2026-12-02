<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('checkout_coupon_redemptions',function(Blueprint $t){$t->id();$t->unsignedBigInteger('discount_id');$t->unsignedBigInteger('user_id');$t->unsignedBigInteger('order_id')->unique();$t->unsignedBigInteger('amount_paise');$t->timestamps();$t->index(['discount_id','user_id']);}); }
 public function down(): void {Schema::dropIfExists('checkout_coupon_redemptions');}
};
