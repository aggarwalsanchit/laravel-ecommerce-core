<?php
namespace App\Services;
use App\Models\Vendor\Shop;
class BasicShipping {
 public static function fee(Shop $shop,int $subtotal):int {return $shop->free_shipping_threshold_paise !== null && $subtotal >= (int)$shop->free_shipping_threshold_paise ? 0 : (int)$shop->shipping_fee_paise;}
 public static function quote(array $lines):array { $groups=[];foreach($lines as $l){$id=$l['product']->shop_id;$groups[$id]=($groups[$id]??0)+$l['paise']*$l['qty'];} $out=[];foreach(Shop::whereIn('id',array_keys($groups))->get() as $shop){$out[$shop->id]=['name'=>$shop->shop_name,'fee'=>self::fee($shop,$groups[$shop->id])];}return $out; }
}
