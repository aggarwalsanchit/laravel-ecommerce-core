<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash,Password,RateLimiter};
use Illuminate\Validation\Rule;
use App\Models\{User,Product,ProductRating,Country,State,Category,Brand};
class CustomerController extends Controller {
 private function admin(){ $a=Auth::guard('admin')->user();abort_unless($a && $a->is_active && $a->hasRole('super_admin'),403);return $a; }
 public function index(Request $r){
  $this->admin();
  $d=$r->validate(['q'=>'nullable|string|max:150','status'=>'nullable|in:active,inactive']);
  $users=User::query()->when($d['q']??null,fn($q,$v)=>$q->where(fn($q)=>$q->where('name','like',"%$v%")->orWhere('email','like',"%$v%")->orWhere('phone','like',"%$v%")))->when($d['status']??null,fn($q,$v)=>$q->where('is_active',$v==='active'))->withCount('orders')->latest()->paginate(20)->withQueryString();
  return view('management.customers.index',['users'=>$users,'panel'=>'admin']);
 }
 public function show(User $user){
  $this->admin();
  $orders=$user->orders()->with('shop','shippingAddress','billingAddress','payments','items')->withCount('items')->latest()->paginate(20);
  $addresses=$user->addresses()->with('country','state')->get();
   $totals=$user->orders()->where('currency','INR')->selectRaw('COALESCE(SUM(paid_amount),0) as paid, COALESCE(SUM(refunded_amount),0) as refunded')->first();
  return view('management.customers.show',['paymentTotals'=>$totals,'customer'=>$user,'orders'=>$orders,'addresses'=>$addresses,'panel'=>'admin']);
 }
 public function status(Request $r,User $user){$this->admin();$d=$r->validate(['is_active'=>'required|boolean']);$user->forceFill(['is_active'=>$d['is_active'],'remember_token'=>\Illuminate\Support\Str::random(60)])->save();if ($r->expectsJson()) return response()->json(['success'=>true,'message'=>'Customer status updated.']);return back()->with('success','Customer status updated.');}
 public function reviews(Request $r){ $this->admin();$d=$r->validate(['status'=>'nullable|in:approved,hidden','rating'=>'nullable|integer|between:1,5']);$reviews=ProductRating::with(['product','user'])->when($d['status']??null,fn($q,$v)=>$q->where('is_approved',$v==='approved'))->when($d['rating']??null,fn($q,$v)=>$q->where('rating',$v))->latest()->paginate(20)->withQueryString();return view('admin.pages.customers.reviews',compact('reviews'));}
 public function moderate(Request $r,ProductRating $rating){$a=$this->admin();$d=$r->validate(['is_approved'=>'required|boolean','admin_reply'=>'nullable|string|max:2000']);$rating->update($d+['replied_by'=>$a->id,'replied_at'=>now()]);return back()->with('success','Review updated.');}
}