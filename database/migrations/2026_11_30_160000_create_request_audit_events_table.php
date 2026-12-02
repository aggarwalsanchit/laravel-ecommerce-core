<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('request_audit_events', function(Blueprint $t) {
 $t->id(); $t->string('panel',20); $t->unsignedBigInteger('actor_id')->nullable(); $t->unsignedBigInteger('shop_id')->nullable(); $t->string('route_name',190); $t->string('method',10); $t->unsignedSmallInteger('status'); $t->string('event_type',30); $t->timestamp('created_at');
 $t->index(['shop_id','id']); $t->index(['panel','id']); $t->index(['event_type','id']); $t->index('created_at');
 }); }
 public function down(): void { Schema::dropIfExists('request_audit_events'); }
};
