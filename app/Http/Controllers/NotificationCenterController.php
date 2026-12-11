<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class NotificationCenterController extends Controller {
 private function actor(Request $r){$guard=$r->routeIs('admin.*')?'admin':($r->routeIs('vendor.*')?'vendor':'web');$actor=$r->user($guard);abort_unless($actor && $actor->is_active,403);return $actor;}
 public function socketAuth(Request $r){
  $actor=$this->actor($r);
  abort_unless(\App\Services\NotificationRealtime::enabled(),503);
  $d=$r->validate(['socket_id'=>['required','string','regex:/^[0-9]+\.[0-9]+$/','max:80'],'channel_name'=>'required|string|max:150']);
  $channel=\App\Services\NotificationRealtime::channel($actor->getMorphClass(),(int)$actor->id);
  abort_unless(hash_equals($channel,$d['channel_name']),403);
  return response(\App\Services\NotificationRealtime::client()->authorizeChannel($channel,$d['socket_id']),200,['Content-Type'=>'application/json','Cache-Control'=>'private, no-store']);
 }
 public function index(Request $r){$actor=$this->actor($r);if($actor->unreadNotifications()->update(['read_at'=>now()])){\App\Services\NotificationRealtime::changed($actor->getMorphClass(),(int)$actor->id);}$rows=$actor->notifications()->latest()->paginate(20);$unread=$actor->unreadNotifications()->count();$prefix=$r->routeIs('admin.*')?'admin':($r->routeIs('vendor.*')?'vendor':'frontend');return view($prefix==='frontend'?\App\Services\StorefrontPages::view('frontend.account.notifications'):'management.pages.notifications',compact('rows','unread','prefix'));}
 public function feed(Request $r){$actor=$this->actor($r);$prefix=$r->routeIs('admin.*')?'admin':($r->routeIs('vendor.*')?'vendor':'frontend');return response()->json(['unread'=>$actor->unreadNotifications()->count(),'items'=>$actor->notifications()->latest()->limit(8)->get()->map(fn($n)=>['title'=>(string)($n->data['title']??'Notification'),'message'=>(string)($n->data['message']??''),'time'=>$n->created_at->diffForHumans(),'unread'=>$n->read_at===null,'read_url'=>route($prefix.'.notifications.read',$n->id)])->values()])->header('Cache-Control','private, no-store');}
 public function read(Request $r,string $id){$actor=$this->actor($r);$actor->notifications()->findOrFail($id)->markAsRead();\App\Services\NotificationRealtime::changed($actor->getMorphClass(),(int)$actor->id);return $r->expectsJson()?response()->noContent():back();}
 public function readAll(Request $r){$actor=$this->actor($r);$actor->unreadNotifications()->update(['read_at'=>now()]);\App\Services\NotificationRealtime::changed($actor->getMorphClass(),(int)$actor->id);return $r->expectsJson()?response()->noContent():back();}
}
