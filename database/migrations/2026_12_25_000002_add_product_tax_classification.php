<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('product_tax_classifications',function(Blueprint $t){$t->foreignId('product_id')->primary()->constrained('products')->cascadeOnDelete();$t->string('hsn_code',8);$t->unsignedSmallInteger('rate_basis_points');$t->text('review_note');$t->timestamp('reviewed_at');$t->timestamps();});}
 public function down():void {Schema::dropIfExists('product_tax_classifications');}
};
