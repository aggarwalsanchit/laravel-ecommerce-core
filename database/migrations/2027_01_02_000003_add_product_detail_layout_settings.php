<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('website_settings', function(Blueprint $t){$t->boolean('show_detail_description')->default(true);$t->boolean('show_detail_viewers')->default(false);$t->string('detail_viewer_mode',12)->default('actual');foreach(['detail_delivery_text','detail_return_text','detail_payment_icons'] as $f)$t->string($f)->nullable();});
  Schema::table('products',function(Blueprint $t){$t->boolean('show_size_guide')->default(false);$t->text('size_guide_text')->nullable();});
 }
 public function down(): void {Schema::table('products',fn(Blueprint $t)=>$t->dropColumn(['show_size_guide','size_guide_text']));Schema::table('website_settings',fn(Blueprint $t)=>$t->dropColumn(['show_detail_description','show_detail_viewers','detail_viewer_mode','detail_delivery_text','detail_return_text','detail_payment_icons']));}
};
