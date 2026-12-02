<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::create('business_alert_keys',function(Blueprint $t){$t->string('event_key',64)->primary();$t->timestamp('created_at');});}
 public function down():void{Schema::dropIfExists('business_alert_keys');}
};
