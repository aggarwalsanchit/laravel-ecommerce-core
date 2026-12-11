<?php
namespace App\Services;
use App\Models\{Product,Category};
use Illuminate\Support\Facades\{DB,Schema};
final class StorefrontWholesaleContacts {
 public const SCOPES=['all'=>'All shop products','product'=>'Specific product','category'=>'Category (including descendants)','size'=>'Size','color'=>'Color','attribute'=>'Product attribute','attribute_value'=>'Attribute value'];
 public function categoryIds(Product $p): array {
  $p->loadMissing('categories');$ids=$p->categories->modelKeys();if($p->primary_category_id)$ids[]=(int)$p->primary_category_id;
  $ids=array_values(array_unique(array_map('intval',$ids)));$frontier=$ids;
  while($frontier){$parents=Category::whereIn('id',$frontier)->whereNotNull('parent_id')->pluck('parent_id')->map(fn($id)=>(int)$id)->unique()->all();$frontier=array_values(array_diff($parents,$ids));$ids=array_merge($ids,$frontier);}
  return $ids;
 }
 public function contacts(Product $p): array {
  if(!$p->shop_id || !Schema::hasTable('shop_wholesale_contacts'))return [];
  $rules=DB::table('shop_wholesale_contacts')->where('shop_id',$p->shop_id)->get();if($rules->isEmpty())return [];
  $p->loadMissing(['variants','attributeValues']);$categories=$this->categoryIds($p);$result=[];
  foreach($p->variants->isEmpty()?collect([null]):$p->variants as $v){
   $matched=$rules->filter(fn($r)=>match($r->scope){'all'=>true,'product'=>(int)$r->target_id===(int)$p->id,'category'=>in_array((int)$r->target_id,$categories,true),'size'=>$v && (int)$v->size_id===(int)$r->target_id,'color'=>$v && (int)$v->color_id===(int)$r->target_id,'attribute'=>$p->attributeValues->contains(fn($a)=>(int)$a->attribute_id===(int)$r->target_id),'attribute_value'=>$p->attributeValues->contains(fn($a)=>(int)$a->attribute_value_id===(int)$r->target_id),default=>false});
   $rule=$matched->sortBy([fn($a,$b)=>array_search($a->scope,['product','size','color','attribute_value','attribute','category','all'],true)<=>array_search($b->scope,['product','size','color','attribute_value','attribute','category','all'],true),fn($a,$b)=>$a->id<=>$b->id])->first();
   if($rule && preg_match('/^\+[1-9][0-9]{7,14}$/D',$rule->phone))$result[(string)($v?->id??0)]=$rule->phone;
  }return $result;
 }
}
