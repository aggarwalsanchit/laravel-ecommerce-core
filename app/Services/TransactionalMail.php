<?php
namespace App\Services;
use Illuminate\Support\Facades\{Mail,URL};
class TransactionalMail {
 public static function send(string $email,string $event,string $title,string $message,?string $actionUrl=null,?string $actionLabel=null,?string $code=null,?string $securityNote=null):void {
  [$title,$messageText]=NotificationTemplates::render($title,$message,'',$event);
  Mail::send('emails.transactional',compact('title','messageText','actionUrl','actionLabel','code','securityNote'),fn($m)=>$m->to($email)->subject($title));
 }
 public static function verification($actor,string $panel):void {
  $route=match($panel){'customer'=>StorefrontPages::active()?'frontend.storefront.email.verify':'frontend.email.verify','vendor'=>'vendor.email.verify','admin'=>'admin.email.verify'};
  $url=URL::temporarySignedRoute($route,now()->addMinutes(60),['id'=>$actor->id,'hash'=>sha1($actor->email)]);
  self::send($actor->email,$panel.'_verify','Verify your email','Welcome to '.config('app.name').'. Please confirm your email address to receive account and order notifications.',$url,'Verify email',null,'This link expires in 60 minutes. If you did not request this email, ignore it.');
 }
 public static function welcome($actor,string $panel):bool {
  try {self::verification($actor,$panel);return true;}catch(\Throwable $e){report($e);return false;}
 }
}
