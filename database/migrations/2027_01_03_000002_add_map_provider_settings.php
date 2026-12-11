<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasColumn('website_settings','map_provider')) Schema::table('website_settings',fn(Blueprint $t)=>$t->string('map_provider',16)->default('none'));
  if (!Schema::hasColumn('website_settings','map_daily_limit')) Schema::table('website_settings',fn(Blueprint $t)=>$t->unsignedSmallInteger('map_daily_limit')->default(100));
  if (!Schema::hasTable('map_lookup_usage')) Schema::create('map_lookup_usage',function(Blueprint $t){$t->date('day')->primary();$t->unsignedInteger('calls')->default(0);});
 }
 public function down(): void {Schema::dropIfExists('map_lookup_usage');Schema::table('website_settings',fn(Blueprint $t)=>$t->dropColumn(['map_provider','map_daily_limit']));}
};
