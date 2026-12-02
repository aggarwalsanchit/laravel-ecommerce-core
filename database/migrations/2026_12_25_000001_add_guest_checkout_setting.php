<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('website_settings',function(Blueprint $t){$t->boolean('guest_checkout_enabled')->default(true);$t->string('receipt_brand_name',120)->nullable();$t->string('receipt_footer_text',500)->nullable();});}
 public function down():void {Schema::table('website_settings',fn(Blueprint $t)=>$t->dropColumn(['guest_checkout_enabled','receipt_brand_name','receipt_footer_text']));}
};
