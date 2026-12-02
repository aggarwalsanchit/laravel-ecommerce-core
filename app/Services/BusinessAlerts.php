<?php
namespace App\Services;
use App\Models\{Admin,Vendor};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class BusinessAlerts {
 public function admins(string $title,string $message): void {
  Admin::where('is_active',true)->role('super_admin')->chunkById(100,function($rows) use($title,$message){foreach($rows as $a)$this->send($a,$title,$message);});
 }
 public function vendorReview(int $shop, string $title, string $message): void {
  Admin::where('is_active',true)->chunkById(100,function($rows) use($shop,$title,$message){
   foreach($rows as $a) if($a->can('view_vendors') && $a->can('approve_vendors')) $this->send($a,$title,$message,null,$shop);
  });
 }
 public function owner(int $shop,string $title,string $message,?string $key=null,array $extra=[]): void {
  $v=Vendor::where('shop_id',$shop)->where('is_owner',true)->where('is_active',true)->first();
  if($v)$this->send($v,$title,$message,$key,null,$extra);
 }
 public function attributeReview(string $kind,int $id,int $vendorId): void {
  Admin::where('is_active',true)->chunkById(100,function($rows) use($kind,$id,$vendorId){
   foreach($rows as $a) if($a->can('view_attributes') && $a->can('edit_attributes')) $this->send($a,'Attribute request awaiting review',"Vendor #{$vendorId} submitted {$kind} request #{$id}.","attribute-review:{$kind}:{$id}",null,['attribute_review_kind'=>$kind,'attribute_review_id'=>$id]);
  });
 }
 public function attributeDecision(int $vendorId,string $kind,int $id,string $status): void {
  $v=Vendor::whereKey($vendorId)->where('is_active',true)->first();
  if($v)$this->send($v,'Attribute request reviewed',"Your {$kind} request #{$id} was {$status}. Open your requests to view the review note.","attribute-decision:{$kind}:{$id}:{$status}");
 }
 public static function canReviewCatalog($admin,string $kind): bool {
  return in_array($kind,['sizes','colors','brands','categories'],true) && $admin->can('view_'.$kind) && $admin->can('edit_'.$kind);
 }
 public function catalogReview(string $kind,int $id,int $vendorId): void {
  Admin::where('is_active',true)->chunkById(100,function($rows) use($kind,$id,$vendorId){
   foreach($rows as $a) if(self::canReviewCatalog($a,$kind)) $this->send($a,'Catalog request awaiting review',"Vendor #{$vendorId} submitted {$kind} request #{$id}.","catalog-review:{$kind}:{$id}",null,['catalog_review_kind'=>$kind,'catalog_review_id'=>$id]);
  });
 }
 public function catalogDecision(int $vendorId,string $kind,int $id,string $status): void {
  $v=Vendor::whereKey($vendorId)->where('is_active',true)->first();
  if($v)$this->send($v,'Catalog request reviewed',"Your {$kind} request #{$id} was {$status}. Open your requests to view the review note.","catalog-decision:{$kind}:{$id}:{$status}");
 }
 public function productReview(\App\Models\Product $product): void {
  Admin::where('is_active',true)->chunkById(100,function($rows) use($product){
   foreach($rows as $a) if($a->can('view_all_products') && $a->can('edit_all_products')) $this->send($a,'Product awaiting review',"Shop #{$product->shop_id} submitted product #{$product->id} ({$product->name}) for review.",null,null,['product_review_id'=>$product->id]);
  });
 }
 public function productDecision(\App\Models\Product $product): void {
  $this->owner($product->shop_id,'Product moderation updated',"Product #{$product->id} ({$product->name}) was {$product->approval_status}. Open the product to read the review note.");
 }
 private function send($actor,string $title,string $message,?string $key=null,?int $reviewShop=null,array $extra=[]): void {
  DB::transaction(function() use($actor,$title,$message,$key,$reviewShop,$extra){
   if($key && !DB::table('business_alert_keys')->insertOrIgnore(['event_key'=>hash('sha256',$key.'|'.$actor->getMorphClass().'|'.$actor->id),'created_at'=>now()]))return;
   $id=(string)Str::uuid();
   DB::table('notifications')->insert(['id'=>$id,'type'=>'business_alert','notifiable_type'=>$actor->getMorphClass(),'notifiable_id'=>$actor->id,'data'=>json_encode(compact('title','message')+($reviewShop===null?[]:['review_shop_id'=>$reviewShop])+$extra,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
   \App\Services\NotificationRealtime::changed($actor->getMorphClass(),(int)$actor->id);
   if(config('order_notifications.email_enabled')) NotificationOutbox::add('business',[$actor::class,(int)$actor->id,$id,(int)($actor->shop_id??0)]);
  });
 }
}
