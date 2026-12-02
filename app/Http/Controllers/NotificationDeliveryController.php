<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
class NotificationDeliveryController extends Controller {
 private function actor(Request $r){$a=$r->user('admin');abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403);return $a;}
 public function index(Request $r){$this->actor($r);$rows=DB::table('notification_email_deliveries')->select('id','kind','status','attempts','available_at','created_at','updated_at')->orderByDesc('created_at')->paginate(50);return view('management.pages.notification-deliveries',compact('rows'));}
 public function resolve(Request $r,string $id){
  $a=$this->actor($r);
  $d=$r->validate(['password'=>'required|string','confirmed'=>'accepted','outcome'=>'required|in:sent,failed']);
  abort_unless(Hash::check($d['password'],$a->password),403);
  abort_unless(DB::table('notification_email_deliveries')->where('id',$id)->where('status','sending')->where('updated_at','<=',now()->subHour())->update(['status'=>$d['outcome'],'updated_at'=>now()]),409);
  \Illuminate\Support\Facades\Log::notice('Interrupted email manually resolved',['delivery_id'=>$id,'admin_id'=>$a->id,'outcome'=>$d['outcome']]);
  return back()->with('success','Interrupted delivery resolved. Failed deliveries require a separate confirmed retry.');
 }
 public function retry(Request $r,string $id){$a=$this->actor($r);$d=$r->validate(['password'=>'required|string','confirmed'=>'accepted']);abort_unless(Hash::check($d['password'],$a->password),403);abort_unless(DB::table('notification_email_deliveries')->where('id',$id)->where('status','failed')->update(['status'=>'pending','attempts'=>0,'available_at'=>now(),'updated_at'=>now()]),409);return back()->with('success','Delivery scheduled for retry.');}
}
