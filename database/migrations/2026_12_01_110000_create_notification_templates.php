<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('notification_templates',function(Blueprint $t){$t->string('event',40)->primary();$t->string('subject',180);$t->text('body');$t->timestamps();});}
 public function down():void {Schema::dropIfExists('notification_templates');}
};
