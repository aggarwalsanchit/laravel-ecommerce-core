<?php
namespace App\Services;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class ProductEngagement {
 public static function journey():?string {
  if(app()->runningInConsole() || !request()->hasSession())return null;
  $session=request()->session();$id=$session->get('engagement_journey');
  if(!is_string($id)||!Str::isUuid($id)){$id=(string)Str::uuid();$session->put('engagement_journey',$id);}return $id;
 }
 /** Attribute clicks refer to a product-owned attribute row, not a purchasable option. */
 public function record(Product $p,string $event,?int $variant=null,?string $platform=null,int $qty=1,float $amount=0,?int $attributeRow=null,?int $rating=null,?string $journey=null):void {
  $p->loadMissing(['categories','brand','attributeValues.attribute','attributeValues.attributeValue']);
  $v=$variant?$p->variants()->with(['color','size'])->findOrFail($variant):null;
  $attributes=$p->attributeValues;
  if($event==='attribute_click')$attributes=$attributes->where('id',$attributeRow);
  elseif(in_array($event,['variant_select','color_select','size_select'],true))$attributes=collect();
  $d=['product'=>[$p->id.': '.$p->name],'category'=>$p->categories->map(fn($c)=>$c->id.': '.$c->name)->all(),'brand'=>$p->brand?[$p->brand->id.': '.$p->brand->name]:[], 'variant'=>$v?[$v->id.': '.$v->sku]:[], 'color'=>$v?->color && $event!=='size_select'?[$v->color->id.': '.$v->color->name]:[], 'size'=>$v?->size && $event!=='color_select'?[$v->size->id.': '.$v->size->name]:[], 'attribute'=>$attributes->map(fn($a)=>$a->attribute_id.': '.$a->attribute?->name.' = '.($a->attributeValue?->value??$a->value))->unique()->values()->all()];
  $quantity=in_array($event,['cart_add','cart_remove','cart_qty_increase','cart_qty_decrease','order_line'],true)?$qty:null;
  $journey=$event==='order_line'?$journey:($journey??self::journey());
  DB::transaction(function()use($p,$v,$event,$platform,$d,$qty,$amount,$quantity,$rating,$journey,$attributes){
   DB::table('product_engagement_events')->insert(['shop_id'=>$p->shop_id,'product_id'=>$p->id,'event'=>$event,'platform'=>$platform,'dimensions'=>json_encode($d,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE),'quantity'=>$quantity,'amount_paise'=>$event==='order_line'?(int)round($amount*100):null,'rating_score'=>$rating,'journey_id'=>$journey,'created_at'=>now()]);
   app(DailyEngagement::class)->record($p,$v,$event,$qty,$amount,$attributes,$rating);
  },3);
 }
 public function tryRecord(Product $p,string $event,?int $variant=null,?string $platform=null,int $qty=1,float $amount=0,?int $attributeRow=null,?int $rating=null):void {
  try{$this->record($p,$event,$variant,$platform,$qty,$amount,$attributeRow,$rating);}catch(\Throwable $e){report($e);}
 }
}
