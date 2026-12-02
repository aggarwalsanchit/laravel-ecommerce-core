<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('exchange_requests',fn(Blueprint $t)=>$t->timestamp('stock_restored_at')->nullable());}
 public function down():void {throw new \RuntimeException('Cannot safely discard exchange stock restoration markers.');}
};
