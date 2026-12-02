<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('homepage_sections',function(Blueprint $t){$t->string('section_key',32)->primary();$t->string('heading',120);$t->boolean('enabled');$t->unsignedInteger('sort_order');$t->unsignedInteger('item_limit');$t->timestamps();});}
 public function down():void {Schema::dropIfExists('homepage_sections');}
};
