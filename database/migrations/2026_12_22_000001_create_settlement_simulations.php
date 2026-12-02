<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('settlement_simulations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $t->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $t->unsignedBigInteger('admin_id');
            $t->uuid('reference')->unique();
            $t->unsignedBigInteger('gross_paise');
            $t->unsignedBigInteger('commission_paise');
            $t->unsignedBigInteger('seller_paise');
            $t->string('billing_model', 32);
            $t->timestamp('eligible_at');
            $t->timestamp('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('settlement_simulations'); }
};
