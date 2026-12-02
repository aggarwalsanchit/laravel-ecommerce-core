<?php
namespace App\Jobs;
use App\Models\{Admin,Vendor};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
class SendBusinessAlertEmail implements ShouldQueue {
 use Queueable;
 public int $tries=3; public int $timeout=45;
 public function backoff():array{return [60,300,900];}
 public function __construct(public string $type,public int $id,public string $notificationId,public int $shopId){}
 public function handle():bool {
  if(!config('order_notifications.email_enabled'))return false;
  $a=match($this->type){Admin::class=>Admin::whereKey($this->id)->where('is_active',true)->first(),Vendor::class=>Vendor::whereKey($this->id)->where('shop_id',$this->shopId)->where('is_active',true)->first(),default=>null};
  if(!$a || !$a->email_verified_at || !filter_var($a->email,FILTER_VALIDATE_EMAIL))return false;
  $n=$a->notifications()->where('type','business_alert')->find($this->notificationId);if(!$n)return false;
  if($a instanceof Admin && isset($n->data['product_review_id'])) { if (!$a->can('view_all_products') || !$a->can('edit_all_products')) return false; }
  elseif($a instanceof Admin && (isset($n->data['catalog_review_kind']) ? !\App\Services\BusinessAlerts::canReviewCatalog($a,$n->data['catalog_review_kind']) : (isset($n->data['attribute_review_kind']) ? !($a->can('view_attributes') && $a->can('edit_attributes')) : (isset($n->data['review_shop_id']) ? !($a->can('view_vendors') && $a->can('approve_vendors')) : !$a->hasRole('super_admin'))))) return false;
  $title=(string)$n->data['title'];$message=(string)$n->data['message'];
  if(!\App\Services\NotificationPreferences::allows($a,$title))return false;
  [$title,$message]=\App\Services\NotificationTemplates::render($title,$message);
  $attachment=null;$filename=null;
  if($a instanceof Vendor && $a->is_owner && config('order_notifications.attach_pdf') && isset($n->data['subscription_receipt_id'])){
   $receipts=app(\App\Services\SubscriptionReceipt::class);$row=$receipts->record((int)$n->data['subscription_receipt_id'],(int)$a->shop_id);$attachment=$receipts->bytes($row);$filename=$receipts->filename($row);
  }
  Mail::send('emails.business-notification',['title'=>$title,'messageText'=>$message],function($m)use($a,$title,$attachment,$filename){$m->to($a->email)->subject($title);if($attachment!==null)$m->attachData($attachment,$filename,['mime'=>'application/pdf']);});
        return true;
 }
}
