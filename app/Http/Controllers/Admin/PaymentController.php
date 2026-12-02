<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Order,OrderPayment};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
class PaymentController extends Controller {
 public function index(Request $r){return app(\App\Services\PaymentDirectory::class)->view($r,'admin');}
 public function collect(Request $r,Order $order){abort_unless($r->user('admin')->hasRole('super_admin'),403);$d=$r->validate(['reference'=>'required|string|max:100']);DB::transaction(function()use($order,$r,$d){$o=Order::lockForUpdate()->findOrFail($order->id);$p=$o->payments()->where('payment_method','cod')->lockForUpdate()->sole();abort_unless($o->status==='delivered' && $p->status==='pending' && $o->payment_status==='unpaid' && $p->amount===$o->grand_total,409);$p->update(['status'=>'completed','paid_at'=>now(),'gateway_reference'=>$d['reference']]);$o->update(['payment_status'=>'paid','paid_amount'=>$p->amount]);$o->statusHistory()->create(['field'=>'payment_status','from'=>'unpaid','to'=>'paid','changed_by'=>$r->user('admin')->id,'changed_by_type'=>'admin','note'=>'COD collection manually confirmed']);});return back()->with('success','COD collection recorded.');}
}
