<?php
namespace App\Services;
use App\Models\{Product,WebsiteSetting};
use Illuminate\Support\Facades\{Cache,DB};
class StorefrontViewerActivity {
 public function forProduct(Product $product): ?array {
  $s=WebsiteSetting::current(); if(!$s?->show_detail_viewers)return null;
  $demo=$s->detail_viewer_mode==='random' && app()->environment(['local','testing']);
  $mode=$demo?'random':'actual';
  try {$count=Cache::remember("storefront:viewers:v1:{$product->shop_id}:{$product->id}:{$mode}",600,fn()=> $demo?random_int(1,30):DB::table('product_engagement_events')->where('shop_id',$product->shop_id)->where('product_id',$product->id)->where('event','view')->whereBetween('created_at',[now()->subMinutes(10),now()])->whereNotNull('journey_id')->distinct()->count('journey_id'));return $count>0?compact('count','demo'):null;}catch(\Throwable $e){report($e);return null;}
 }
}
