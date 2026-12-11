<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
 public function up(): void {
  foreach (['show_detail_delivery','show_detail_return','show_delivery_pin','show_detail_payment_methods'] as $field) {
   if (!Schema::hasColumn('website_settings',$field)) Schema::table('website_settings',fn(Blueprint $t)=>$t->boolean($field)->default(true));
  }
  // Clear only known template demo strings; do not invent shipping/return promises.
  DB::table('website_settings')->whereIn('detail_delivery_text',['Estimate delivery times: 7-20 days (International), 2-4 days (United States).','Estimated delivery times: 7-20 days (International), 2-4 days (United States).'])->update(['detail_delivery_text'=>null]);
  DB::table('website_settings')->where('detail_return_text','Return within 30 days of purchase. Duties & taxes are non-refundable.')->update(['detail_return_text'=>null]);
 }
 public function down(): void {Schema::table('website_settings',fn(Blueprint $t)=>$t->dropColumn(['show_detail_delivery','show_detail_return','show_delivery_pin','show_detail_payment_methods']));}
};
