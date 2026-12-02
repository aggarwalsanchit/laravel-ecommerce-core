<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('notification_email_deliveries',function(Blueprint $t){$t->uuid('id')->primary();$t->string('kind',20);$t->text('payload');$t->string('status',20)->default('pending');$t->unsignedInteger('attempts')->default(0);$t->timestamp('available_at');$t->timestamps();$t->index(['status','available_at']);});}
 public function down():void {Schema::dropIfExists('notification_email_deliveries');}
};
