<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Services\StorefrontSearch;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
use Tests\TestCase;
final class StorefrontNaturalSearchTest extends TestCase
{
    protected function setUp():void
    {
        parent::setUp();
        config(['database.default'=>'search_memory','database.connections.search_memory'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);DB::purge('search_memory');
        Schema::create('shops',fn(Blueprint $t)=>[$t->id(),$t->string('account_status')]);
        Schema::create('products',function(Blueprint $t){$t->id();$t->unsignedBigInteger('shop_id');$t->unsignedBigInteger('primary_category_id')->nullable();$t->unsignedBigInteger('brand_id')->nullable();$t->string('name');$t->string('sku')->nullable();$t->text('short_description')->nullable();$t->text('description')->nullable();$t->decimal('price',12,2);$t->boolean('status')->default(true);$t->string('approval_status')->default('approved');$t->integer('stock_quantity')->default(10);$t->boolean('track_stock')->default(true);$t->string('stock_status')->default('instock');$t->softDeletes();});
        Schema::create('categories',fn(Blueprint $t)=>[$t->id(),$t->string('name'),$t->unsignedBigInteger('parent_id')->nullable(),$t->boolean('status')->default(true),$t->string('approval_status')->default('approved')]);
        Schema::create('product_categories',fn(Blueprint $t)=>[$t->unsignedBigInteger('product_id'),$t->unsignedBigInteger('category_id')]);
        Schema::create('brands',fn(Blueprint $t)=>[$t->id(),$t->string('name'),$t->boolean('status')->default(true)]);
        foreach(['colors','sizes'] as $table)Schema::create($table,fn(Blueprint $t)=>[$t->id(),$t->string('name'),$t->string('code')->nullable(),$t->boolean('status')->default(true),$t->string('approval_status')->default('approved')]);
        Schema::create('product_variants',function(Blueprint $t){$t->id();foreach(['product_id','color_id','size_id'] as $c)$t->unsignedBigInteger($c)->nullable();$t->string('sku')->nullable();$t->decimal('price',12,2);$t->integer('stock_quantity')->default(10);$t->string('stock_status')->default('instock');$t->integer('sort_order')->default(0);});
        Schema::create('product_tier_prices',fn(Blueprint $t)=>[$t->id(),$t->unsignedBigInteger('product_id'),$t->unsignedBigInteger('variant_id')->nullable(),$t->integer('min_quantity'),$t->integer('max_quantity')->nullable(),$t->decimal('price',12,2)]);
        Schema::create('checkout_stock_reservations',fn(Blueprint $t)=>[$t->unsignedBigInteger('product_id'),$t->unsignedBigInteger('variant_key'),$t->integer('quantity')]);
        Schema::create('attributes',fn(Blueprint $t)=>[$t->id(),$t->boolean('status')->default(true),$t->string('approval_status')->default('approved'),$t->boolean('is_searchable')->default(true),$t->boolean('show_on_product_page')->default(true)]);
        Schema::create('attribute_values',fn(Blueprint $t)=>[$t->id(),$t->string('value'),$t->string('label')->nullable(),$t->boolean('status')->default(true)]);
        Schema::create('product_attribute_values',fn(Blueprint $t)=>[$t->id(),$t->unsignedBigInteger('product_id'),$t->unsignedBigInteger('attribute_id'),$t->unsignedBigInteger('attribute_value_id')->nullable(),$t->text('value')->nullable()]);
        DB::table('shops')->insert([['id'=>1,'account_status'=>'verified'],['id'=>2,'account_status'=>'pending']]);
        DB::table('categories')->insert([['id'=>1,'name'=>'Men','parent_id'=>null],['id'=>2,'name'=>'Jackets','parent_id'=>1],['id'=>3,'name'=>'Women','parent_id'=>null],['id'=>4,'name'=>'Jackets','parent_id'=>3]]);
        DB::table('colors')->insert([['id'=>1,'name'=>'Navy Blue'],['id'=>2,'name'=>'Red']]);DB::table('sizes')->insert([['id'=>1,'name'=>'Medium','code'=>'M'],['id'=>2,'name'=>'XL','code'=>'XL']]);
        foreach([1,2,3,4,5,6,7] as $id)DB::table('products')->insert(['id'=>$id,'shop_id'=>$id===5?2:1,'primary_category_id'=>$id===6?4:2,'name'=>'Leather Jacket '.$id,'price'=>1500,'status'=>$id!==4,'approval_status'=>$id===7?'pending':'approved']);
        foreach([[11,1,1,1,1500],[21,2,1,2,1400],[22,2,2,1,1200],[31,3,1,1,3000],[41,4,1,1,1000],[51,5,1,1,1000],[61,6,1,1,1000],[71,7,1,1,1000]] as [$id,$p,$c,$s,$price])DB::table('product_variants')->insert(['id'=>$id,'product_id'=>$p,'color_id'=>$c,'size_id'=>$s,'price'=>$price]);
        DB::table('checkout_stock_reservations')->insert(['product_id'=>6,'variant_key'=>61,'quantity'=>10]);
    }
    private function search(string $term,array $facets=[]):array
    {
        $q=Product::storefrontVisible();$i=StorefrontSearch::filter($q,$term,$facets);$products=$q->orderBy('products.id')->get();return [$products->pluck('id')->all(),StorefrontSearch::matchingVariants($products,$i)];
    }
    public function test_same_variant_price_visibility_and_stock():void
    {
        [$ids,$matches]=$this->search('show blue jackets size M under ₹2000');self::assertSame([1,6],$ids);self::assertSame([1=>11,6=>61],$matches);
        self::assertSame([1],$this->search('blue M jacket under 2000 in stock')[0]);
        self::assertSame([1,3],$this->search('blue M jacket for men')[0]);
        self::assertSame([2],$this->search('blue jacket',['sizes'=>[2]])[0]);
        self::assertSame([],$this->search('blue jacket',['colors'=>[2]])[0]);
    }
    public function test_quantity_one_tier_price_not_bulk_only_price():void
    {
        DB::table('product_tier_prices')->insert(['product_id'=>3,'variant_id'=>31,'min_quantity'=>10,'price'=>1000]);
        self::assertSame([1,6],$this->search('blue M jacket under 2000')[0]);
        DB::table('product_tier_prices')->insert(['product_id'=>3,'variant_id'=>31,'min_quantity'=>1,'max_quantity'=>1,'price'=>1800]);
        self::assertSame([1,3,6],$this->search('blue M jacket under 2000')[0]);
    }
}
