<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void {
        Schema::create('storefront_product_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->nullable()->constrained('shops')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->string('scope_key', 64);
            $table->string('name', 30);
            $table->string('name_key', 60);
            $table->string('system_key', 30)->nullable()->unique();
            $table->char('background_color', 7);
            $table->char('text_color', 7)->default('#FFFFFF');
            $table->unsignedSmallInteger('sort_order')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['scope_key', 'name_key']);
            $table->index(['shop_id', 'product_id', 'is_active']);
        });
        $rows = [];
        foreach ([['featured','Featured','#8809E3'],['trending','Trending','#6265FE'],['new','New','#499F30'],['hot','Hot','#EE7F00'],['sale','Sale','#DB1215'],['limited','Limited Edition','#8809E3'],['exclusive','Exclusive','#171717'],['bestseller','Bestseller','#6265FE'],['festive','Festive Collection','#B22B59'],['restocked','Back in Stock','#499F30']] as $i => [$key,$name,$color]) {
            $rows[] = ['scope_key'=>'global','name'=>$name,'name_key'=>strtolower($name),'system_key'=>$key,'background_color'=>$color,'text_color'=>'#FFFFFF','sort_order'=>($i+1)*10,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()];
        }
        DB::table('storefront_product_tags')->insert($rows);
    }
    public function down(): void { Schema::dropIfExists('storefront_product_tags'); }
};
