<?php
namespace App\Http\Controllers;
use App\Services\NotificationTemplates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
class NotificationTemplateController extends Controller {
 private function actor(Request $r){$a=$r->user('admin');abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403);return $a;}
 public function index(Request $r){$this->actor($r);$events=NotificationTemplates::events();$templates=DB::table('notification_templates')->get()->keyBy('event');$selected=$r->query('event');if(!is_string($selected)||!isset($events[$selected]))$selected=array_key_first($events);return view('management.pages.notification-templates',compact('events','templates','selected'));}
 public function update(Request $r){$a=$this->actor($r);$d=$r->validate(['event'=>'required|in:'.implode(',',array_keys(NotificationTemplates::events())),'action'=>'required|in:save,restore','subject'=>'required_if:action,save|nullable|string|max:180|not_regex:/[\r\n]/','body'=>'required_if:action,save|nullable|string|max:4000','password'=>'required|string']);abort_unless(Hash::check($d['password'],$a->password),403);if($d['action']==='restore'){DB::table('notification_templates')->where('event',$d['event'])->delete();}else{DB::table('notification_templates')->upsert([['event'=>$d['event'],'subject'=>$d['subject'],'body'=>$d['body'],'created_at'=>now(),'updated_at'=>now()]],['event'],['subject','body','updated_at']);}if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Template updated.']); return redirect()->route('admin.notifications.templates',['event'=>$d['event']])->with('success','Template updated.');}
 public function preview(Request $r){
  $a=$this->actor($r);
  $d=$r->validate(['event'=>'required|in:'.implode(',',array_keys(NotificationTemplates::events())),'action'=>'required|in:preview,test','subject'=>['required','string','max:180','not_regex:/[\r\n]/'],'body'=>'required|string|max:4000','password'=>'required|string']);
  abort_unless(Hash::check($d['password'],$a->password),403);
  $vars=['{title}'=>NotificationTemplates::events()[$d['event']],'{message}'=>'This is a sample notification. No real customer information is used.','{order}'=>'DEMO-001','{app}'=>config('app.name')];
  $title=mb_substr(trim(preg_replace('/[\x00-\x1f\x7f]/u',' ',strtr($d['subject'],$vars))),0,180);$messageText=strtr($d['body'],$vars);
  $security=isset(NotificationTemplates::SECURITY[$d['event']]);
  $actionUrl=$security && !in_array($d['event'],['guest_otp','password_changed'],true)?'https://example.invalid/demo-only':null;
  $actionLabel=$actionUrl?'Example action button':null;$code=$d['event']==='guest_otp'?'123456':null;$securityNote=$security?'Example only. No real reset or verification credential.':null;
  $view=$security?'emails.transactional':'emails.business-notification';
  $data=compact('title','messageText','actionUrl','actionLabel','code','securityNote');
  if($d['action']==='test'){
   abort_unless(config('order_notifications.email_enabled') && $a->email_verified_at && filter_var($a->email,FILTER_VALIDATE_EMAIL),422,'Enable email and verify your admin address first.');
   \Illuminate\Support\Facades\Mail::send($view,$data,fn($m)=>$m->to($a->email)->subject($title));
   return back()->with('success','Test message accepted by configured mail transport.');
  }
  return view($view,$data);
 }
}
