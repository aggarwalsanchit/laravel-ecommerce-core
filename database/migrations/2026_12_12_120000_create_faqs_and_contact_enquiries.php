<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('cms_faq_categories',function(Blueprint $t){$t->id();$t->string('title',150);$t->unsignedInteger('sort_order')->default(0);$t->boolean('is_published')->default(false);$t->timestamps();});
 Schema::create('cms_faqs',function(Blueprint $t){$t->id();$t->foreignId('category_id')->constrained('cms_faq_categories')->restrictOnDelete();$t->string('question',255);$t->text('answer');$t->unsignedInteger('sort_order')->default(0);$t->boolean('is_published')->default(false);$t->timestamps();});
 Schema::create('cms_contact_enquiries',function(Blueprint $t){$t->id();$t->string('name',150);$t->string('email',254);$t->string('subject',200);$t->text('message');$t->string('status',20)->default('new')->index();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('cms_contact_enquiries');Schema::dropIfExists('cms_faqs');Schema::dropIfExists('cms_faq_categories');}
};
