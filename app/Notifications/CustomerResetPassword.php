<?php
namespace App\Notifications;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
class CustomerResetPassword extends ResetPassword {
 protected function resetUrl($notifiable){return route(\App\Services\StorefrontPages::active()?'frontend.storefront.password.reset':'frontend.password.reset',['token'=>$this->token,'email'=>$notifiable->getEmailForPasswordReset()]);}
 public function toMail($notifiable){
  [$title,$messageText]=\App\Services\NotificationTemplates::render('Reset your password','We received a password reset request for your account.','','customer_reset');
  return (new MailMessage)->subject($title)->view('emails.transactional',['title'=>$title,'messageText'=>$messageText,'actionUrl'=>$this->resetUrl($notifiable),'actionLabel'=>'Reset password','securityNote'=>'This link expires in '.config('auth.passwords.users.expire',60).' minutes. If you did not request a reset, ignore this email.']);
 }
}
