<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('shop_subscriptions',fn(Blueprint $t)=>$t->string('gateway_order_id',100)->nullable()->unique());}
 public function down():void {Schema::table('shop_subscriptions',function(Blueprint $t){$t->dropUnique(['gateway_order_id']);$t->dropColumn('gateway_order_id');});}
};
