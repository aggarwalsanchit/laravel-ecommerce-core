<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BrandSeeder extends Seeder
{
    public const BRANDS = [
        'atelier'=>['Aarohi Studio Demo','OCHAKA-FASHION-ATELIER',["Women's Fashion",'Traditional Wear','Salwar Suits','Kurtis','Anarkalis','Shawls','Stoles & Scarves','Accessories','Jackets & Coats','Belts','Belt Buckles']],
        'studio-wear'=>['Mira Label Demo','OCHAKA-FASHION-STUDIO-WEAR',["Men's Fashion","Women's Fashion",'Clothing','Accessories','Jackets','Jackets & Coats','Belts','Belt Buckles','Wallets','Card Holders','Shawls','Stoles & Scarves']],
    ];
    public function run(): void
    {
        DB::transaction(function(){
            foreach(self::BRANDS as $key=>[$name,$code,$categories]) {
                $slug='ochaka-fashion-'.$key;
                $brand=DB::table('brands')->where('slug',$slug)->first();
                if(!$brand) {
                    if(DB::table('brands')->where('code',$code)->exists()) throw new RuntimeException('Brand code collision: '.$code);
                    $id=DB::table('brands')->insertGetId(['name'=>$name,'slug'=>$slug,'code'=>$code,'description'=>'Fashion and accessories demo brand.','status'=>true,'is_featured'=>true,'meta_title'=>$name,'created_at'=>now(),'updated_at'=>now()]);
                } else { $id=$brand->id; }
                foreach(DB::table('categories')->whereIn('name',$categories)->where('status',true)->pluck('id') as $category) {
                    DB::table('brand_category')->insertOrIgnore(['brand_id'=>$id,'category_id'=>$category,'created_at'=>now(),'updated_at'=>now()]);
                }
            }
        });
    }
}
