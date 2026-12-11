<?php
namespace App\Services;
use App\Models\Product;
class StorefrontStockAlerts {
 public function available(Product $p,int $variantKey=0):bool {
  $variants=$p->variants;
  foreach($variants->isEmpty()?collect([$p]):$variants as $v){$key=$variants->isEmpty()?null:$v->id;if($variantKey && (int)$key!==$variantKey)continue;$tracked=$key!==null||$p->track_stock;if($v->stock_status==='instock' && (!$tracked || $v->stock_quantity>CheckoutReservations::held($p->id,$key)))return true;}
  return false;
 }
 public function label(Product $p,int $key):string {
  $v=$key?$p->variants->firstWhere('id',$key):null;
  return $p->name.($v?' ('.implode(' / ',array_filter([$v->color?->name,$v->size?->name,'#'.$v->id])).')':'');
 }
}
