<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('shops',function(Blueprint $t){$t->unsignedInteger('shipping_fee_paise')->default(0);$t->unsignedInteger('free_shipping_threshold_paise')->nullable();});}
 public function down():void {Schema::table('shops',fn(Blueprint $t)=>$t->dropColumn(['shipping_fee_paise','free_shipping_threshold_paise']));}
};
