<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('guest_checkouts',function(Blueprint $t){$t->string('verified_email')->nullable()->index();$t->timestamp('email_verified_at')->nullable();});}
 public function down():void {Schema::table('guest_checkouts',function(Blueprint $t){$t->dropIndex(['verified_email']);$t->dropColumn(['verified_email','email_verified_at']);});}
};
