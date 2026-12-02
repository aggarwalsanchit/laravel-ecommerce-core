<?php
namespace App\Observers;
use App\Models\{Order,Product,User,Vendor};
use App\Models\Vendor\Shop;
use App\Services\BusinessAlerts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
class BusinessAlertObserver {
 private function later(callable $callback):void {DB::afterCommit(function()use($callback){try{$callback(app(BusinessAlerts::class));}catch(\Throwable $e){report($e);}});}
 public function created(Model $m):void {
  $id=$m->id;
  if($m instanceof User)$this->later(fn($a)=>$a->admins('New customer registration',"Customer #$id registered."));
  if($m instanceof Vendor && $m->is_owner)$this->later(fn($a)=>$a->admins('New vendor registration',"Vendor #$id registered."));
  if($m instanceof Order)$this->later(fn($a)=>$a->admins('New order',"Order #$id was placed."));
 }
 public function updated(Model $m):void {
  $id=$m->id;
  if($m instanceof Shop){
   if($m->wasChanged('account_status')){$status=(string)$m->account_status;$title=match($status){'verified'=>'Shop approved','rejected'=>'Shop rejected','suspended'=>'Shop suspended',default=>'Shop status updated'};$this->later(fn($a)=>$a->owner($id,$title,"Shop #$id status: $status. Sign in to review details and any required changes."));}
   if($m->wasChanged('ready_for_approve') && $m->ready_for_approve)$this->later(fn($a)=>$a->admins('Shop awaiting review',"Shop #$id is ready for approval."));
  }
  if($m instanceof \App\Models\ProductVariant && $m->wasChanged('stock_quantity')){
   $p=$m->product; if($p && $p->track_stock){
    $shop=(int)$p->shop_id;$old=(int)$m->getOriginal('stock_quantity');$new=(int)$m->stock_quantity;$threshold=max(0,(int)$p->low_stock_threshold);
    if(($old>0 && $new<=0)||($old>$threshold && $new<=$threshold)){$title=$new<=0?'Out of stock':'Low stock';$this->later(fn($a)=>$a->owner($shop,$title,"Variant #$id stock: $new."));}
   }
  }
  if($m instanceof Product){
   $shop=(int)$m->shop_id;
   if($m->wasChanged('approval_status')){$status=(string)$m->approval_status;$this->later(fn($a)=>$a->owner($shop,'Product moderation updated',"Product #$id status: $status."));}
   if($m->track_stock && $m->wasChanged('stock_quantity')){
    $old=(int)$m->getOriginal('stock_quantity');$new=(int)$m->stock_quantity;$threshold=max(0,(int)$m->low_stock_threshold);
    if(($old>0 && $new<=0)||($old>$threshold && $new<=$threshold)){$title=$new<=0?'Out of stock':'Low stock';$this->later(fn($a)=>$a->owner($shop,$title,"Product #$id stock: $new."));}
   }
  }
  if($m instanceof Order){
   $shop=(int)$m->shop_id;
   if($m->wasChanged('status') && $m->status==='cancelled')$this->later(fn($a)=>$a->admins('Order cancelled',"Order #$id was cancelled."));
   if($m->wasChanged('refunded_amount') && (float)$m->refunded_amount>(float)$m->getOriginal('refunded_amount'))$this->later(function($a)use($id,$shop){$a->admins('Order refund updated',"Order #$id refund amount increased.");$a->owner($shop,'Order refund updated',"Order #$id refund amount increased.");});
  }
 }
}
