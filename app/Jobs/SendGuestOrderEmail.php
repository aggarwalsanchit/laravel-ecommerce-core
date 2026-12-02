<?php
namespace App\Jobs;
use App\Models\Order;
use App\Services\GuestOrderEmails;
use Illuminate\Support\Facades\{DB,Mail};
class SendGuestOrderEmail {
 public function __construct(public int $orderId,public string $event,public string $emailHash) {}
 public function handle():bool {
  if (!config('order_notifications.email_enabled') || !config('order_notifications.guest_email_enabled')) return false;
  $order=Order::whereNull('user_id')->find($this->orderId);
  if (!$order || !isset(GuestOrderEmails::EVENTS[$this->event]) || !filter_var($order->customer_email,FILTER_VALIDATE_EMAIL) || !hash_equals($this->emailHash,hash('sha256',(string)$order->customer_email))) return false;
  if (!DB::table('guest_checkout_orders')->where('order_id',$order->id)->exists()) return false;
  [$title,$message]=GuestOrderEmails::EVENTS[$this->event];
  // Guest email is unverified: do not include order number, products, amounts, addresses or access secrets.
  $tracking=\App\Services\GuestOrderAccess::link($order);
  [$title,$message]=\App\Services\NotificationTemplates::render($title,$message,$tracking?$order->order_number:'','order_'.$this->event);
  if(!$tracking)return false; // Never send guest order information to an unverified email.
  $receipt=config('order_notifications.attach_pdf') && in_array($this->event,['placed','paid'],true) ? app(\App\Services\OrderReceipt::class)->bytes($order):null;
  Mail::send('emails.guest-order-notification',['title'=>$title,'messageText'=>$message,'tracking'=>$tracking,'orderNumber'=>$tracking?$order->order_number:null],function($mail)use($order,$title,$receipt){$mail->to($order->customer_email)->subject($title);if($receipt!==null)$mail->attachData($receipt,\App\Services\OrderReceipt::filename($order),['mime'=>'application/pdf']);});
  return true;
 }
}
