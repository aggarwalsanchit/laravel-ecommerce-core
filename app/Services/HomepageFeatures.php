<?php
namespace App\Services;
use App\Models\{Product,Category,Brand};
use App\Models\Vendor\Shop;
use Illuminate\Support\Facades\DB;
class HomepageFeatures {
 public const KINDS=['products','categories','brands','shops'];
 public function query(string $kind){return match($kind){'products'=>Product::storefrontVisible(),'categories'=>Category::active(),'brands'=>Brand::active(),'shops'=>Shop::query()->where('account_status','verified'),default=>abort(404)};}
 public function selected(string $kind,int $limit=24){
  $limit=max(1,min(24,$limit));
  $q=$this->query($kind);
  $table=$q->getModel()->getTable();
  $positions=DB::table('homepage_features')->where('kind',$kind);
  $q->whereIn($table.'.id',(clone $positions)->select('target_id'))
    ->orderBy((clone $positions)->select('sort_order')->whereColumn('target_id',$table.'.id')->limit(1))
    ->orderBy((clone $positions)->select('id')->whereColumn('target_id',$table.'.id')->limit(1))->limit($limit);
  if($kind==='products')$q->with(['shop','mainImage','images'])->withApprovedRatingSummary();
  return $q->get();
 }
}
