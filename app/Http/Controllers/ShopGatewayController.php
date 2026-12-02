<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
class ShopGatewayController extends Controller {
 private function owner(Request $r){$v=$r->user('vendor');abort_unless($v && $v->is_active && $v->is_owner && $v->hasRole('store_owner') && $v->shop?->isVerified() && $v->shop->isThirdParty(),403);return $v;}
 private function audit($shop,$type,$actor,$action){DB::table('shop_gateway_audit')->insert(['shop_id'=>$shop,'actor_type'=>$type,'actor_id'=>$actor,'action'=>$action,'created_at'=>now()]);}
 public function vendorIndex(Request $r){$v=$this->owner($r);return view('management.pages.shop-gateway',['admin'=>false,'shop'=>$v->shop]);}
 public function preferences(Request $r){
  $v=$this->owner($r);$d=$r->validate(['accepts_cod'=>'required|boolean','accepts_razorpay'=>'required|boolean','password'=>'required|string|max:255']);
  abort_unless(Hash::check($d['password'],$v->password),403);
  if(!$d['accepts_cod'] && !$d['accepts_razorpay'])return back()->withErrors(['methods'=>'Select at least one payment method.']);
  DB::transaction(function()use($v,$d){DB::table('shops')->where('id',$v->shop_id)->update(['accepts_cod'=>$d['accepts_cod'],'accepts_razorpay'=>$d['accepts_razorpay'],'updated_at'=>now()]);$this->audit($v->shop_id,'vendor',$v->id,'preferences_updated');});
  return back()->with('success','Shop payment methods saved. Existing payment attempts are unaffected.');
 }
}
