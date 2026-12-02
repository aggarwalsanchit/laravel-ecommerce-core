<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
class PersistentCart {
 public function sync(Request $r): void {
  $u=$r->user('web');
  if (!$u) {
   if ($r->session()->has('cart_owner')) {
    $r->session()->forget(['cart','cart_owner','checkout_cart','checkout_token']);
   }
   if (!$r->session()->has('cart')) {
    $raw=$r->cookie('guest_cart');
    $items=is_string($raw)?json_decode($raw,true):null;
    $r->session()->put('cart',is_array($items)?$items:[]);
   }
   return;
  }
  $guest=$r->session()->get('cart_owner')===null ? $r->session()->get('cart',[]) : [];
  if (!$guest && $r->session()->get('cart_owner')===null) {
   $raw=$r->cookie('guest_cart'); $guest=is_string($raw)?(json_decode($raw,true)?:[]):[];
  }
  $items=DB::transaction(function() use($u,$guest){
   DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
   $items=$this->read($u->id);
   foreach($guest as $key=>$item){
    if(isset($items[$key])) $items[$key]['qty']=max($items[$key]['qty'],$item['qty']);
    else $items[$key]=$item;
   }
   if($guest) $this->write($u->id,$items);
   return $items;
  },3);
  if ($guest && count($items)>100) {
   $r->session()->flash('error','Your guest items were preserved. Remove items until your cart has at most 100 different products before adding more.');
  }
  $r->session()->put(['cart'=>$items,'cart_owner'=>$u->id]);
  Cookie::queue(Cookie::forget('guest_cart','/'));
 }
 private function read(int $id): array { $raw=DB::table('customer_carts')->where('user_id',$id)->value('items'); return $raw?json_decode($raw,true,512,JSON_THROW_ON_ERROR):[]; }
 private function write(int $id,array $items): void { DB::table('customer_carts')->upsert([['user_id'=>$id,'items'=>json_encode($items,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]],['user_id'],['items','updated_at']); }
 public function change(Request $r, callable $fn): void {
  $u=$r->user('web');
  if($u){$items=DB::transaction(function()use($u,$fn){DB::table('users')->where('id',$u->id)->lockForUpdate()->first();$items=$fn($this->read($u->id));$this->write($u->id,$items);return $items;},3);}
  else {$items=$fn($r->session()->get('cart',[])); if(count($items)>20) app(CheckoutService::class)->fail('Guest carts support up to 20 different items. Sign in for a larger cart.'); Cookie::queue(Cookie::make('guest_cart',json_encode($items,JSON_THROW_ON_ERROR),525600,'/',null,config('session.secure'),true,false,'lax'));}
  $r->session()->put('cart',$items);
 }
 public function checkout(Request $r, callable $fn): void {
  $u=$r->user('web');
  DB::transaction(function()use($u,$r,$fn){DB::table('users')->where('id',$u->id)->lockForUpdate()->first();$items=$this->read($u->id);if($items!==$r->session()->get('checkout_cart')) app(CheckoutService::class)->fail('Your cart changed. Please review checkout again.');$fn($items);$this->write($u->id,[]);},3);
  $r->session()->forget(['cart','checkout_token','checkout_cart']);
 }
}
