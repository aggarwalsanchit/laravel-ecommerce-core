<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
final class EngagementRollup {
 public function process(int $id):bool {
  return DB::transaction(function()use($id){
   $e=DB::table('product_engagement_events')->where('id',$id)->lockForUpdate()->first();if(!$e||$e->aggregated_at)return false;
   $dimensions=json_decode($e->dimensions,true,512,JSON_THROW_ON_ERROR);
   foreach(EngagementDimensions::labels($dimensions,$e->platform) as $dimension=>$labels){foreach($labels as $label){
    $key=['shop_id'=>$e->shop_id,'date'=>substr((string)$e->created_at,0,10),'dimension'=>$dimension,'dimension_key'=>EngagementDimensions::key($dimension,$label),'event'=>$e->event];
    DB::table('shop_daily_engagement')->upsert([$key+['dimension_label'=>$label]],array_keys($key),['dimension_label']);
    DB::table('shop_daily_engagement')->where($key)->incrementEach(['event_count'=>1,'quantity'=>(int)$e->quantity,'quantity_events'=>$e->quantity===null?0:1,'amount_paise'=>(int)$e->amount_paise,'amount_events'=>$e->amount_paise===null?0:1,'rating_sum'=>(int)$e->rating_score,'rating_events'=>$e->rating_score===null?0:1]);
   }}
   DB::table('product_engagement_events')->where('id',$id)->update(['aggregated_at'=>now()]);return true;
  },3);
 }
}
