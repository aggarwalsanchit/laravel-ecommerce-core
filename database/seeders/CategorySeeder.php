<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CategorySeeder extends Seeder
{
    public const TREE = [
        'Fashion' => [
            "Men's Fashion" => [
                'Clothing' => ['Jackets' => []],
                'Accessories' => ['Belts'=>[], 'Belt Buckles'=>[], 'Wallets'=>[], 'Card Holders'=>[], 'Caps & Hats'=>[], 'Gloves'=>[], 'Ties & Bow Ties'=>[], 'Cufflinks'=>[]],
            ],
            "Women's Fashion" => [
                'Traditional Wear' => ['Salwar Suits'=>[], 'Kurtis'=>[], 'Anarkalis'=>[]],
                'Clothing' => ['Jackets & Coats'=>[]],
                'Accessories' => ['Shawls'=>[], 'Stoles & Scarves'=>[], 'Belts'=>[], 'Belt Buckles'=>[], 'Handbags'=>[], 'Wallets'=>[], 'Hair Accessories'=>[], 'Jewelry'=>[], 'Gloves'=>[]],
            ],
        ],
    ];
    public function run(): void
    {
        DB::transaction(fn()=> $this->seedTree(self::TREE));
        if (app()->environment('local','testing')) $this->call(StorefrontCategoryImageSeeder::class);
        $this->command?->info('Fashion-only categories seeded. Existing unrelated records are not deleted.');
    }
    private function seedTree(array $tree, ?object $parent=null): void
    {
        $order=0;
        foreach($tree as $name=>$children) {
            $slug=($parent ? $parent->slug.'-' : '').Str::slug($name);
            $row=DB::table('categories')->where('parent_id',$parent?->id)->where('name',$name)->orderBy('id')->first();
            if(!$row) {
                if(DB::table('categories')->where('slug',$slug)->exists()) throw new RuntimeException('Category slug collision: '.$slug);
                $id=DB::table('categories')->insertGetId(['name'=>$name,'slug'=>$slug,'parent_id'=>$parent?->id,'level'=>$parent ? $parent->level+1 : 0,'path'=>$parent ? ($parent->path ? $parent->path.'/' : '').$parent->id : null,'order'=>++$order,'description'=>'Explore '.$name,'meta_title'=>$name,'status'=>true,'approval_status'=>'approved','show_in_menu'=>true,'created_at'=>now(),'updated_at'=>now()]);
                $row=DB::table('categories')->find($id);
            } else { ++$order; }
            if(!$row->status || $row->approval_status!=='approved') throw new RuntimeException('Approve and enable category before seeding: '.$name);
            $this->seedTree($children,$row);
        }
    }
}
