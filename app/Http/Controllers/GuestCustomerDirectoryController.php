<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class GuestCustomerDirectoryController extends Controller {
 public function index(Request $r){
  $panel=$r->routeIs('admin.*')?'admin':'vendor';$actor=$r->user($panel);
  abort_unless($actor?->is_active && ($panel==='admin'?$actor->hasRole('super_admin'):($actor->shop?->isVerified() && $actor->can('view_orders') && $actor->shop_id)),403);
  $d=$r->validate(['q'=>'nullable|string|max:150']);
  $query=DB::table('orders as o')->whereNull('o.deleted_at')->whereNull('o.user_id')->whereExists(function($q){$q->selectRaw('1')->from('guest_checkout_orders as g')->join('guest_checkouts as b','b.token','=','g.token')->whereColumn('g.order_id','o.id')->whereNotNull('b.email_verified_at')->whereRaw('b.verified_email = LOWER(o.customer_email)');})->when($panel==='vendor',fn($q)=>$q->where('o.shop_id',$actor->shop_id))->when($d['q']??null,fn($q,$text)=>$q->where(fn($q)=>$q->where('o.customer_email','like','%'.$text.'%')->orWhere('o.order_number','like','%'.$text.'%')));
  $guests=(clone $query)->selectRaw('LOWER(o.customer_email) AS email, o.currency, COUNT(*) AS order_count, SUM(o.paid_amount) AS paid, SUM(o.refunded_amount) AS refunded, MAX(o.created_at) AS last_order')->groupByRaw('LOWER(o.customer_email), o.currency')->orderByDesc('last_order')->paginate(25)->withQueryString();
  $orders=isset($d['q'])&&filter_var($d['q'],FILTER_VALIDATE_EMAIL)?(clone $query)->whereRaw('LOWER(o.customer_email) = ?',[strtolower($d['q'])])->select('o.order_number','o.customer_name','o.status','o.payment_status','o.currency','o.paid_amount','o.created_at')->orderByDesc('o.id')->paginate(25,['*'],'orders_page')->withQueryString():null;
  return view('management.customers.guests',compact('guests','orders','panel'));
 }
}
