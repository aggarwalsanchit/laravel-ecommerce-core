<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
class CustomerController extends Controller {
 private function shopId(): int {
  $v=auth('vendor')->user();
  abort_unless($v && $v->is_active && $v->shop?->isVerified() && $v->can('view_orders'),403);
  return (int)$v->shop_id;
 }
 public function index(Request $r){
  $shop=$this->shopId();
  $d=$r->validate(['q'=>'nullable|string|max:150']);
  $scope=fn($q)=>$q->where('shop_id',$shop);
  $users=User::whereHas('orders',$scope)->withCount(['orders'=>$scope])->when($d['q']??null,fn($q,$v)=>$q->where(fn($q)=>$q->where('name','like',"%$v%")->orWhere('email','like',"%$v%")))->latest()->paginate(20)->withQueryString();
  return view('management.customers.index',['users'=>$users,'panel'=>'vendor']);
 }
 public function show(User $user){
  $shop=$this->shopId();
  $query=$user->orders()->where('shop_id',$shop);
  abort_unless((clone $query)->exists(),404);
  $orders=$query->with('shop','shippingAddress','billingAddress','payments','items')->withCount('items')->latest()->paginate(20);
   $totals=$user->orders()->where('shop_id',$shop)->where('currency','INR')->selectRaw('COALESCE(SUM(paid_amount),0) as paid, COALESCE(SUM(refunded_amount),0) as refunded')->first();
  return view('management.customers.show',['paymentTotals'=>$totals,'customer'=>$user,'orders'=>$orders,'addresses'=>collect(),'panel'=>'vendor']);
 }
}
