<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class StorefrontSubscriberController extends Controller {
 private function authorizeAdmin(Request $r):void {$a=$r->user('admin');abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403);}
 public function index(Request $r){
  $this->authorizeAdmin($r);
  $data=$r->validate(['status'=>'nullable|in:confirmed,pending,unsubscribed','search'=>'nullable|string|max:254']);
  $status=$data['status']??'';$search=$data['search']??'';
  $query=DB::table('storefront_newsletter_subscriptions');
  if($status==='confirmed')$query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
  if($status==='pending')$query->whereNull('confirmed_at')->whereNull('unsubscribed_at');
  if($status==='unsubscribed')$query->whereNotNull('unsubscribed_at');
  if($search!=='')$query->where('email','like','%'.$search.'%');
  $rows=$query->select('id','email','confirmed_at','unsubscribed_at','created_at')->latest('id')->paginate(30)->withQueryString();
  return view('management.pages.storefront-subscribers',compact('rows','status','search'));
 }
 public function unsubscribe(Request $r,int $subscriber){
  $this->authorizeAdmin($r);
  DB::table('storefront_newsletter_subscriptions')->where('id',$subscriber)->whereNull('unsubscribed_at')->update(['unsubscribed_at'=>now(),'token'=>Str::random(64),'updated_at'=>now()]);
  if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Subscription marked unsubscribed.']); return back()->with('success','Subscription marked unsubscribed.');
 }
}
