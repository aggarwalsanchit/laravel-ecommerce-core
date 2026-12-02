<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('notification_preferences',function(Blueprint $t){$t->id();$t->string('scope',20);$t->unsignedBigInteger('actor_id');$t->string('event',50);$t->boolean('enabled');$t->timestamps();$t->unique(['scope','actor_id','event']);});}
 public function down():void {Schema::dropIfExists('notification_preferences');}
};
