<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('exchange_replacement_attempts',function(Blueprint $t){$t->id();$t->foreignId('exchange_request_id')->constrained('exchange_requests')->restrictOnDelete();$t->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();$t->timestamp('created_at');});}
 public function down():void {throw new \RuntimeException('Preserve replacement attempt history.');}
};
