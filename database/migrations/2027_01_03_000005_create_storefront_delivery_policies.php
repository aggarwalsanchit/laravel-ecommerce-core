<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('storefront_delivery_policies', function (Blueprint $t) {
            $t->id();
            // Zero denotes the marketplace; positive values denote a shop.
            $t->unsignedBigInteger('shop_id')->default(0);
            $t->string('pattern', 20);
            $t->boolean('serviceable')->default(true);
            $t->unsignedSmallInteger('min_days');
            $t->unsignedSmallInteger('max_days');
            $t->timestamps();
            $t->unique(['shop_id', 'pattern']);
        });
    }
    public function down(): void { Schema::dropIfExists('storefront_delivery_policies'); }
};
