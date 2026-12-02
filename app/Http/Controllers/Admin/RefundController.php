<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\OrderPayment;
use App\Services\RazorpayRefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
class RefundController extends Controller {
 private function authorizeAdmin(Request $r):void {abort_unless($r->user('admin')?->hasRole('super_admin'),403);}
 public function show(Request $r,OrderPayment $payment){$this->authorizeAdmin($r);abort_unless($payment->payment_method==='razorpay' && !$payment->shared_gateway_payment_id,404);return view('management.pages.refunds',['payment'=>$payment,'refunds'=>DB::table('payment_refunds')->where('order_payment_id',$payment->id)->latest()->paginate(30)]);}
 public function store(Request $r,OrderPayment $payment,RazorpayRefundService $s){$this->authorizeAdmin($r);$d=$r->validate(['amount'=>'required|regex:/^\d{1,10}(\.\d{1,2})?$/','reason'=>'required|string|max:500','password'=>'required|string|max:255','request_key'=>'required|uuid']);abort_unless(Hash::check($d['password'],$r->user('admin')->password),403);$s->request($payment,(int)round((float)$d['amount']*100),$d['reason'],$r->user('admin')->id,$d['request_key']);return back()->with('success','Refund submitted. Check gateway status below.');}
 public function sync(Request $r,OrderPayment $payment,RazorpayRefundService $s){$this->authorizeAdmin($r);$s->sync($payment);return back()->with('success','Gateway refund history synchronized.');}
}
