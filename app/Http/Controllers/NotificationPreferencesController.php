<?php
namespace App\Http\Controllers;
use App\Services\NotificationPreferences as P;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class NotificationPreferencesController extends Controller {
 private function context(Request $r):array {$guard=$r->routeIs('admin.*')?'admin':($r->routeIs('vendor.*')?'vendor':'web');$a=$r->user($guard);abort_unless($a && $a->is_active,403);$global=$r->routeIs('admin.notifications.global*');if($global)abort_unless($guard==='admin' && $a->hasRole('super_admin'),403);return [$a,$global?'global':P::scope($a),$global?0:(int)$a->id,$guard==='web'?'frontend':$guard,$global];}
 public function index(Request $r){[$a,$scope,$id,$prefix,$global]=$this->context($r);$values=P::values($scope,$id);$events=P::EVENTS;$canGlobal=$prefix==='admin' && $a->hasRole('super_admin');return view($prefix==='frontend'?\App\Services\StorefrontPages::view('frontend.account.notification-preferences'):'management.pages.notification-preferences',compact('values','events','prefix','global','canGlobal'));}
 public function update(Request $r){[$a,$scope,$id,$prefix,$global]=$this->context($r);$rules=[];foreach(P::EVENTS as $key=>$label)$rules['events.'.$key]='required|boolean';if($global)$rules['password']='required|string';$d=$r->validate($rules);if($global)abort_unless(Hash::check($d['password'],$a->password),403);P::save($scope,$id,$d['events']);if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Notification preferences saved.']); return back()->with('success','Notification preferences saved.');}
}
