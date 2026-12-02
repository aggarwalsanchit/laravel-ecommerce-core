<?php
namespace App\Jobs;

use App\Models\{User, Vendor};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendOrderNotificationEmail implements ShouldQueue
{
    use Queueable;
    public int $tries = 3;
    public int $timeout = 45;
    public function backoff(): array { return [60, 300, 900]; }

    public function __construct(
        public string $recipientType,
        public int $recipientId,
        public int $shopId,
        public string $orderNumber,
        public string $title,
        public string $message
    ) {}

    public function handle(): bool
    {
        if (!config('order_notifications.email_enabled')) return false;
        $recipient = match ($this->recipientType) {
            User::class => User::whereKey($this->recipientId)->where('is_active', true)->first(),
            Vendor::class => Vendor::whereKey($this->recipientId)->where('shop_id', $this->shopId)->where('is_owner', true)->where('is_active', true)->first(),
            default => null,
        };
        if (!$recipient || !filter_var($recipient->email, FILTER_VALIDATE_EMAIL)) return false;
        // Only verified addresses receive order information.
        if (!$recipient->email_verified_at) return false;
        if (!\App\Services\NotificationPreferences::allows($recipient,$this->title)) return false;
        $order = \App\Models\Order::where('order_number',$this->orderNumber)->where('shop_id',$this->shopId)->first();
        if (!$order) return false;
        if ($recipient instanceof User && ((int)$order->user_id !== (int)$recipient->id || strcasecmp(trim($order->customer_email),trim($recipient->email))!==0)) return false;
        $receipt = null;
        if ($recipient instanceof User && config('order_notifications.attach_pdf') && ($this->title==='Order placed' || ($this->title==='Payment status updated' && $this->message==='Payment status: paid'))) {
            $receipt = app(\App\Services\OrderReceipt::class)->bytes($order);
        }
        $event=\App\Services\NotificationTemplates::orderEvent($this->title,$this->message);
        $default=$event? (\App\Services\GuestOrderEmails::EVENTS[substr($event,6)]??null):null;
        [$title,$message] = \App\Services\NotificationTemplates::render($default[0]??$this->title,$default[1]??$this->message,$this->orderNumber,$event);
        Mail::send('emails.order-notification', [
            'title' => $title, 'messageText' => $message,
            'orderNumber' => $this->orderNumber,
        ], function ($mail) use ($recipient, $title, $order, $receipt) {
            $mail->to($recipient->email)->subject($title);
            if ($receipt !== null) $mail->attachData($receipt, \App\Services\OrderReceipt::filename($order), ['mime'=>'application/pdf']);
        });
        return true;
    }
}
