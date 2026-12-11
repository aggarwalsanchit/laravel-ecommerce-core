<?php
namespace App\Services;
use Illuminate\Support\Facades\Storage;
final class StorefrontProductSchema {
 public static function data($product,array $inventory,string $url):array {
  $base=['name'=>$product->name,'description'=>\Illuminate\Support\Str::limit(strip_tags($product->description ?? $product->name),500),'image'=>url(Storage::url($product->storefront_image))];
  $offer=static fn($row,$link=null)=>['@type'=>'Offer','url'=>$link??$url,'priceCurrency'=>'INR','price'=>number_format((float)$row['price'],2,'.',''),'availability'=>'https://schema.org/'.($row['inStock']?'InStock':'OutOfStock')];
  if($product->variants->isEmpty())return ['@context'=>'https://schema.org','@type'=>'Product','sku'=>$product->sku]+$base+['offers'=>$offer(reset($inventory))];
  $variants=[];$axes=[];foreach($product->variants as $v){if(!isset($inventory[$v->id]))continue;$row=$inventory[$v->id];$link=$url.'?variant='.$v->id;$name=implode(' — ',array_filter([$product->name,$v->color?->name,$v->size?->name]));$item=['@type'=>'Product','@id'=>$link.'#product','url'=>$link,'name'=>$name,'sku'=>$v->sku,'image'=>$row['image']?:$base['image'],'offers'=>$offer($row,$link)];if($v->color?->name){$item['color']=$v->color->name;$axes['color']='https://schema.org/color';}if($v->size?->name){$item['size']=$v->size->name;$axes['size']='https://schema.org/size';}$variants[]=$item;}
  if(!$variants || !$axes)return ['@context'=>'https://schema.org','@type'=>'Product','sku'=>$product->sku]+$base+['offers'=>array_column($variants,'offers')];
  return ['@context'=>'https://schema.org','@type'=>'ProductGroup','@id'=>$url.'#group','productGroupID'=>(string)$product->id,'url'=>$url,'variesBy'=>array_values($axes),'hasVariant'=>$variants]+$base;
 }
}
