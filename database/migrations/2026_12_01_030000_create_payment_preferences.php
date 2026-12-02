<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::create('payment_preferences',function(Blueprint $t){$t->unsignedTinyInteger('id')->primary();$t->boolean('cod_enabled')->default(true);$t->boolean('online_enabled')->default(true);$t->timestamps();});
  DB::table('payment_preferences')->insert(['id'=>1,'cod_enabled'=>true,'online_enabled'=>true,'created_at'=>now(),'updated_at'=>now()]);
  Schema::create('payment_preference_history',function(Blueprint $t){$t->id();$t->unsignedBigInteger('admin_id');$t->boolean('cod_enabled');$t->boolean('online_enabled');$t->timestamp('created_at');});
 }
 public function down():void {Schema::dropIfExists('payment_preference_history');Schema::dropIfExists('payment_preferences');}
};
