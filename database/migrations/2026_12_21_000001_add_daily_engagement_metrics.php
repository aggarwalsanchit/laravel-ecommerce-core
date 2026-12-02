<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 private const TABLES=['brand_daily_analytics','category_analytics','color_analytics','size_analytics','attribute_analytics'];
 private const COLUMNS=['cart_adds','cart_removes','wishlist_adds','wishlist_removes','share_count','quantity_sold','compare_adds'];
 public function up():void {Schema::table('product_daily_analytics',fn(Blueprint $t)=>$t->unsignedBigInteger('compare_adds')->default(0));foreach(self::TABLES as $name)Schema::table($name,function(Blueprint $t){foreach(self::COLUMNS as $c)$t->unsignedBigInteger($c)->default(0);});}
 public function down():void {Schema::table('product_daily_analytics',fn(Blueprint $t)=>$t->dropColumn('compare_adds'));foreach(self::TABLES as $name)Schema::table($name,fn(Blueprint $t)=>$t->dropColumn(self::COLUMNS));}
};
