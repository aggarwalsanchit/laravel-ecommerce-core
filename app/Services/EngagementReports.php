<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
final class EngagementReports {
 public function events($from,$to,?int $shop){return DB::table('product_engagement_events')->where('created_at','>=',$from)->where('created_at','<',$to)->when($shop!==null,fn($q)=>$q->where('shop_id',$shop));}
 public function rollups($from,$to,?int $shop){return DB::table('shop_daily_engagement')->where('date','>=',$from->toDateString())->where('date','<',$to->toDateString())->when($shop!==null,fn($q)=>$q->where('shop_id',$shop));}
 public function funnel($from,$to,?int $shop):array {
  // One observation = one anonymous browser journey + shop + product. Never infer a journey for historical rows.
  $base=$this->events($from,$to,$shop)->whereNotNull('journey_id');
  $views=(clone $base)->where('event','view')->select('shop_id','product_id','journey_id')->selectRaw('MIN(id) AS view_id')->groupBy('shop_id','product_id','journey_id');
  $carts=DB::query()->fromSub(clone $views,'v')->joinSub((clone $base)->where('event','cart_add')->select('id','shop_id','product_id','journey_id'),'c',function($j){$j->on('v.shop_id','=','c.shop_id')->on('v.product_id','=','c.product_id')->on('v.journey_id','=','c.journey_id')->on('c.id','>','v.view_id');})->select('v.shop_id','v.product_id','v.journey_id')->selectRaw('MIN(c.id) AS cart_id')->groupBy('v.shop_id','v.product_id','v.journey_id');
  $orders=DB::query()->fromSub(clone $carts,'c')->joinSub((clone $base)->where('event','order_line')->select('id','shop_id','product_id','journey_id'),'o',function($j){$j->on('c.shop_id','=','o.shop_id')->on('c.product_id','=','o.product_id')->on('c.journey_id','=','o.journey_id')->on('o.id','>','c.cart_id');})->select('c.shop_id','c.product_id','c.journey_id')->distinct();
  return ['view'=>DB::query()->fromSub($views,'v')->count(),'cart'=>DB::query()->fromSub($carts,'c')->count(),'order'=>DB::query()->fromSub($orders,'o')->count()];
 }
}
