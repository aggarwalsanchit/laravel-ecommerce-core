<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {Schema::create('storefront_newsletter_subscriptions',function(Blueprint $t){$t->id();$t->string('email',254)->unique();$t->string('token',64)->unique();$t->timestamp('confirmed_at')->nullable();$t->timestamp('unsubscribed_at')->nullable();$t->timestamp('last_confirmation_at')->nullable();$t->timestamps();});}
    public function down(): void {Schema::dropIfExists('storefront_newsletter_subscriptions');}
};
