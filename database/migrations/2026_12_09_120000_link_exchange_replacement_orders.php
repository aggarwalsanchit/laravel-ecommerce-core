<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('exchange_requests',fn(Blueprint $t)=>$t->foreignId('replacement_order_id')->nullable()->unique()->constrained('orders')->restrictOnDelete());}
 public function down():void {throw new \RuntimeException('Preserve exchange order links; use a forward migration.');}
};
