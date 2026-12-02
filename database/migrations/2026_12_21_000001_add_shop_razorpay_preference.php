<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('shops',fn(Blueprint $t)=>$t->boolean('accepts_razorpay')->default(true));}
 public function down():void {Schema::table('shops',fn(Blueprint $t)=>$t->dropColumn('accepts_razorpay'));}
};
