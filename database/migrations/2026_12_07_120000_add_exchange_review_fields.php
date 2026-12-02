<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('exchange_requests',function(Blueprint $t){$t->string('rejection_reason',500)->nullable();$t->string('inspection_condition',30)->nullable();$t->string('inspection_note',500)->nullable();$t->timestamp('received_at')->nullable();});Schema::table('exchange_status_history',function(Blueprint $t){$t->unsignedBigInteger('actor_id')->nullable();});}
 public function down():void {Schema::table('exchange_status_history',fn(Blueprint $t)=>$t->dropColumn('actor_id'));Schema::table('exchange_requests',fn(Blueprint $t)=>$t->dropColumn(['rejection_reason','inspection_condition','inspection_note','received_at']));}
};
