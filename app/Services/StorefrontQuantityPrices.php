<?php
namespace App\Services;
use App\Models\{Product,ProductVariant};
final class StorefrontQuantityPrices {
 public function rows(Product $p,?ProductVariant $v,int $limit=1000): array {
  $p->loadMissing('tierPrices');$limit=min(1000,max(0,$limit));if(!$limit)return [];
  $tiers=$p->tierPrices->filter(fn($t)=>$v?(int)$t->variant_id===(int)$v->id:$t->variant_id===null);
  if($tiers->isEmpty())return [];$breaks=[1,$limit+1];foreach($tiers as $t){$min=max(1,(int)$t->min_quantity);$end=$t->max_quantity===null?$limit:min($limit,(int)$t->max_quantity);if($min<=$end){$breaks[]=$min;$breaks[]=$end+1;}}
  $breaks=array_values(array_unique($breaks));sort($breaks);$out=[];$pricing=app(CheckoutPricingService::class);
  for($i=0;$i<count($breaks)-1;$i++){ $min=$breaks[$i];$max=$breaks[$i+1]-1;$price=$pricing->displayUnitPaise($p,$v,$min)/100;$last=array_key_last($out);if($last!==null && $out[$last]['price']===$price)$out[$last]['max']=$max;else $out[]=['min'=>$min,'max'=>$max,'price'=>$price]; }
  return count($out)>1?$out:[];
 }
 public function limit(Product $p,?ProductVariant $v): int {return $v?($v->stock_status==='instock'?max(0,min(1000,(int)$v->stock_quantity)):0):($p->stock_status==='instock'?($p->track_stock?max(0,min(1000,(int)$p->stock_quantity)):1000):0);}
}
