<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::create('product_engagement_events',function(Blueprint $t){$t->id();$t->unsignedBigInteger('shop_id');$t->unsignedBigInteger('product_id');$t->string('event',32);$t->string('platform',24)->nullable();$t->json('dimensions');$t->timestamp('created_at');$t->index(['shop_id','created_at']);$t->index(['product_id','event']);}); }
 public function down():void {Schema::dropIfExists('product_engagement_events');}
};
