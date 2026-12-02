<?php
namespace App\Services;
use App\Models\OrderPayment;
use Illuminate\Http\Request;
class PaymentDirectory {
 public function view(Request $r,string $panel,?int $shop=null){
 $d=$r->validate(['q'=>'nullable|string|max:100','status'=>'nullable|in:pending,processing,completed,failed,cancelled,refunded,partially_refunded','method'=>'nullable|in:cod,razorpay']);
 $q=OrderPayment::whereHas('order',fn($o)=>$o->when($shop!==null,fn($o)=>$o->where('shop_id',$shop)));
 $q->when($d['status']??null,fn($q,$v)=>$q->where('status',$v))->when($d['method']??null,fn($q,$v)=>$q->where('payment_method',$v));
 if($term=$d['q']??null)$q->where(fn($b)=>$b->where('transaction_id','like',"%$term%")->orWhere('shared_gateway_payment_id','like',"%$term%")->orWhere('gateway_reference','like',"%$term%")->orWhereHas('order',fn($o)=>$o->where('order_number','like',"%$term%")->orWhere('customer_name','like',"%$term%")));
 $payments=$q->with('order.shop','order.items','checkoutAttempt:id,instrument')->latest('id')->paginate(30)->withQueryString();
 $refunds=\Illuminate\Support\Facades\DB::table('payment_refunds')->whereIn('order_payment_id',$payments->getCollection()->pluck('id'))->orderByDesc('id')->get(['order_payment_id','gateway_refund_id','amount_paise','status','created_at','updated_at'])->groupBy('order_payment_id');
 return view('management.pages.payments',compact('panel','payments','refunds'));
 }
}
