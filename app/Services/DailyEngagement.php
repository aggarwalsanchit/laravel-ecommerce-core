<?php
namespace App\Services;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
class DailyEngagement {
 // Counts are actions/placed line items, not distinct customers or settled revenue.
 public function record(Product $p,$v,string $event,int $qty,float $amount,$attributes=null,?int $rating=null):void {
  $metric=match($event){'view'=>'views','cart_add'=>'cart_adds','cart_remove'=>'cart_removes','wishlist_add'=>'wishlist_adds','wishlist_remove'=>'wishlist_removes','share_attempt'=>'share_count','order_line'=>'orders','compare_add'=>'compare_adds','product_click'=>'click_count','variant_select'=>'variant_selects','color_select'=>'color_selects','size_select'=>'size_selects','attribute_click'=>'attribute_clicks','cart_qty_increase'=>'cart_qty_increases','cart_qty_decrease'=>'cart_qty_decreases','rating_submit'=>'new_ratings','rating_update'=>'rating_updates',default=>null};
  if(!$metric)return;
  $values=[$metric=>1];if($event==='order_line')$values+=['quantity_sold'=>$qty,'revenue'=>$amount];
  if(in_array($event,['cart_add','cart_qty_increase'],true))$values['cart_units_added']=$qty;
  if(in_array($event,['cart_remove','cart_qty_decrease'],true))$values['cart_units_removed']=$qty;
  $this->add('product_daily_analytics','products',['product_id'=>$p->id],$values,$rating);
  $rename=['views'=>'view_count','orders'=>'order_count','revenue'=>'total_revenue','new_ratings'=>'review_count'];$other=[];foreach($values as $k=>$val)$other[$rename[$k]??$k]=$val;
  if($p->brand_id)$this->add('brand_daily_analytics','brands',['brand_id'=>$p->brand_id],$other,$rating);
  foreach($p->categories->pluck('id')->unique()->sort() as $id)$this->add('category_analytics','categories',['category_id'=>$id],$other,$rating);
  if($v?->color_id && $event!=='size_select')$this->add('color_analytics','colors',['color_id'=>$v->color_id],$other,$rating);
  if($v?->size_id && $event!=='color_select')$this->add('size_analytics','sizes',['size_id'=>$v->size_id],$other,$rating);
  foreach(($attributes??$p->attributeValues)->unique(fn($a)=>$a->attribute_id.':'.$a->attribute_value_id)->sortBy('attribute_id') as $a)$this->add('attribute_analytics','attributes',['attribute_id'=>$a->attribute_id,'attribute_value_id'=>$a->attribute_value_id],$other,$rating);
 }
 private function add(string $table,string $parent,array $keys,array $values,?int $rating):void {
  if(!DB::table($parent)->where('id',reset($keys))->lockForUpdate()->first())return;
  $keys['date']=today()->toDateString();$row=DB::table($table)->where($keys)->orderBy('id')->lockForUpdate()->first();
  $count=$table==='product_daily_analytics'?'new_ratings':'review_count';$avg=$table==='product_daily_analytics'?'avg_rating_daily':'avg_rating';
  $newRating=isset($values[$count]) && $rating!==null;
  if(!$row){$id=DB::table($table)->insertGetId($keys+$values+($newRating?[$avg=>$rating]:[])+['created_at'=>now(),'updated_at'=>now()]);}
  else{$id=$row->id;$updates=['updated_at'=>now()];foreach($values as $col=>$delta)$updates[$col]=DB::raw($col.' + '.(float)$delta);if($newRating)$updates[$avg]=round(((float)$row->$avg*(int)$row->$count+$rating)/((int)$row->$count+1),2);DB::table($table)->where('id',$id)->update($updates);}
  if(isset($values['quantity_sold'])){if($table==='product_daily_analytics')DB::table($table)->where('id',$id)->update(['avg_price_sold'=>DB::raw('revenue / GREATEST(quantity_sold,1)')]);elseif($table!=='brand_daily_analytics')DB::table($table)->where('id',$id)->update(['avg_price'=>DB::raw('total_revenue / GREATEST(quantity_sold,1)')]);}
 }
}
