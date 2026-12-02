<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class HomepageSections {
 public const DEFAULTS=['banners'=>'Homepage banners','categories'=>'Featured categories','brands'=>'Featured brands','shops'=>'Featured shops','products'=>'Featured picks','latest'=>'Featured and latest products','bestsellers'=>'Bestselling products','discounted'=>'Discounted products','subscription'=>'Subscription priority products'];
 public function all(){
  $saved=DB::table('homepage_sections')->get()->keyBy('section_key');$rows=collect();$i=0;
  foreach(self::DEFAULTS as $key=>$title){$i++;$rows->push($saved->get($key) ?? (object)['section_key'=>$key,'heading'=>$title,'enabled'=>$i<=6,'sort_order'=>$i*10,'item_limit'=>$key==='banners'?5:($key==='latest'?12:24)]);}
  return $rows->sortBy([['sort_order','asc'],['section_key','asc']])->values();
 }
}
