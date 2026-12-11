<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('storefront_delivery_rules',function(Blueprint $t){$t->id();$t->string('pin',6)->unique();$t->boolean('serviceable');$t->unsignedSmallInteger('min_days');$t->unsignedSmallInteger('max_days');$t->timestamps();});
  Schema::create('storefront_campaigns',function(Blueprint $t){$t->id();$t->string('subject',150);$t->text('body');$t->timestamp('scheduled_at');$t->string('status',20)->default('scheduled');$t->unsignedBigInteger('cursor')->default(0);$t->unsignedBigInteger('audience_max_id')->default(0);$t->timestamp('audience_at');$t->unsignedInteger('sent')->default(0);$t->unsignedInteger('failed')->default(0);$t->timestamps();$t->index(['status','scheduled_at']);});
  Schema::create('storefront_campaign_deliveries',function(Blueprint $t){$t->id();$t->foreignId('campaign_id')->constrained('storefront_campaigns')->cascadeOnDelete();$t->unsignedBigInteger('subscriber_id');$t->string('status',20);$t->timestamps();$t->unique(['campaign_id','subscriber_id']);});
 }
 public function down():void {Schema::dropIfExists('storefront_campaign_deliveries');Schema::dropIfExists('storefront_campaigns');Schema::dropIfExists('storefront_delivery_rules');}
};
