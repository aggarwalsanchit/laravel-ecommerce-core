<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\SettlementLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettlementController extends Controller
{
    private function admin(Request $request)
    {
        $admin = $request->user('admin');
        abort_unless($admin?->is_active && $admin->hasRole('super_admin'), 403);
        return $admin;
    }
    public function adminIndex(Request $request, SettlementLedger $ledger)
    {
        $this->admin($request);
        return $this->page($request, $ledger, 'admin', null);
    }
    public function vendorIndex(Request $request, SettlementLedger $ledger)
    {
        $vendor = $request->user('vendor');
        abort_unless($vendor?->is_active && $vendor->can('view_withdrawals') && $vendor->shop?->isVerified() && $vendor->shop->isThirdParty(), 403);
        return $this->page($request, $ledger, 'vendor', (int)$vendor->shop_id);
    }
    private function page(Request $request, SettlementLedger $ledger, string $panel, ?int $shop)
    {
        $filters = $request->validate(['q'=>'nullable|string|max:100']);
        $base = $ledger->query($shop);
        if ($q = $filters['q'] ?? null) $base->where(fn($b)=>$b->where('o.order_number','like','%'.$q.'%')->orWhere('s.shop_name','like','%'.$q.'%'));
        // Use a single SQL aggregate over the filtered ledger instead of walking every order in PHP.
        $full = "currency = 'INR' AND payment_status = 'paid' AND paid_amount = grand_total AND paid_amount > 0 AND refunded_amount = 0";
        $review = "currency <> 'INR' OR vendor_type <> 'third_party' OR account_status <> 'verified' OR source = 'exchange' OR financial_review = 1 OR refund_pending = 1 OR exchange_review = 1 OR bank_review = 1 OR refunded_amount > 0 OR (payment_status = 'paid' AND paid_amount = grand_total AND seller_paise + commission_paise <> ROUND(grand_total * 100))";
        $eligible = "$full AND NOT (" . str_replace("source = 'exchange'", "COALESCE(source,'') = 'exchange'", $review) . ") AND simulation_reference IS NULL AND route_reference IS NULL AND status = 'delivered' AND delivered_at IS NOT NULL AND delivered_at <= ?";
        $summary = \Illuminate\Support\Facades\DB::query()->fromSub(clone $base, 'ledger')
            ->selectRaw("COALESCE(SUM(CASE WHEN currency = 'INR' THEN ROUND(paid_amount*100) ELSE 0 END),0) AS paid")
            ->selectRaw("COALESCE(SUM(CASE WHEN $full THEN commission_paise ELSE 0 END),0) AS commission")
            ->selectRaw("COALESCE(SUM(CASE WHEN $full THEN seller_paise ELSE 0 END),0) AS earnings")
            ->selectRaw("COALESCE(SUM(CASE WHEN $eligible THEN seller_paise ELSE 0 END),0) AS eligible", [now()->subDays((int)config('settlements.eligibility_days'))])
            ->selectRaw("COALESCE(SUM(CASE WHEN $full AND NOT (" . str_replace("source = 'exchange'", "COALESCE(source,'') = 'exchange'", $review) . ") AND simulation_reference IS NULL AND route_reference IS NULL AND status <> 'cancelled' AND (status <> 'delivered' OR delivered_at IS NULL OR delivered_at > ?) THEN seller_paise ELSE 0 END),0) AS pending", [now()->subDays((int)config('settlements.eligibility_days'))])
            ->selectRaw("COALESCE(SUM(CASE WHEN route_status = 'processed' THEN seller_paise ELSE 0 END),0) AS route_processed")
            ->selectRaw("COALESCE(SUM(CASE WHEN $review THEN 1 ELSE 0 END),0) AS review")->first();
        $totals = (array)$summary;
        $totals['simulated'] = (int) \Illuminate\Support\Facades\DB::table('settlement_simulations')->when($shop !== null, fn($q)=>$q->where('shop_id',$shop))->sum('seller_paise');
        $rows = $base->orderByDesc('o.id')->paginate(25)->withQueryString();
        return view('management.pages.settlements', compact('rows','totals','ledger','panel'));
    }
    public function attempts(Request $request)
    {
        $this->admin($request);
        $d = $request->validate(['status'=>'nullable|in:initializing,pending,captured,review,completed,expired']);
        $attempts = \Illuminate\Support\Facades\DB::table('checkout_payment_attempts as a')
            ->leftJoin('orders as o','o.id','=','a.order_id')
            ->select('a.id','a.user_id','a.amount_paise','a.gateway_order_id','a.gateway_payment_id','a.status','a.created_at','a.updated_at','a.financial_review','a.expires_at','a.instrument','o.order_number')
            ->when($d['status'] ?? null, fn($q,$status)=>$q->where('a.status',$status))
            ->orderByDesc('a.created_at')->paginate(25)->withQueryString();
        return view('management.pages.checkout-attempts', compact('attempts'));
    }
    public function adminPdf(Request $r,\App\Services\FinancialStatementPdf $pdf){$this->admin($r);return $pdf->download($r,null,'settlements');}
    public function vendorPdf(Request $r,\App\Services\FinancialStatementPdf $pdf){$v=$r->user('vendor');abort_unless($v?->is_active && $v->can('view_withdrawals') && $v->shop?->isVerified() && $v->shop->isThirdParty(),403);return $pdf->download($r,(int)$v->shop_id,'settlements');}
    public function adminStatement(Request $request, SettlementLedger $ledger){$this->admin($request);return $this->statement($ledger,null);}
    public function vendorStatement(Request $request, SettlementLedger $ledger){$vendor=$request->user('vendor');abort_unless($vendor?->is_active && $vendor->can('view_withdrawals') && $vendor->shop?->isVerified() && $vendor->shop->isThirdParty(),403);return $this->statement($ledger,(int)$vendor->shop_id);}
    private function statement(SettlementLedger $ledger,?int $shop){
     return response()->streamDownload(function()use($ledger,$shop){$out=fopen('php://output','w');fputcsv($out,['Order','Shop','Currency','Gross paise','Paid paise','Commission paise','Seller allocation paise','Status','Eligible at','Test settlement reference','Test settlement date','Route test reference','Route transfer ID','Route transfer state','Route settlement state'],',','"','');
      $safe=fn($v)=>preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',(string)$v)?"'".$v:(string)$v;
      foreach($ledger->query($shop)->orderBy('o.id')->cursor() as $r)fputcsv($out,[$safe($r->order_number),$safe($r->shop_name),$safe($r->currency),$ledger->paise($r->grand_total),$ledger->paise($r->paid_amount),(int)$r->commission_paise,(int)$r->seller_paise,$ledger->state($r),$ledger->eligibleAt($r)?->toIso8601String(),$safe($r->simulation_reference),$r->simulated_at,$safe($r->route_reference),$safe($r->route_transfer_id),$safe($r->route_status),$safe($r->route_settlement_status)],',','"','');fclose($out);
     },'seller-earnings.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
    public function routeTest(Request $request,Order $order,\App\Services\RouteTestTransfers $service){$admin=$this->admin($request);$d=$request->validate(['password'=>'required|string|max:255']);abort_unless(Hash::check($d['password'],$admin->password),403);try{$service->submit($order,(int)$admin->id);}catch(\Throwable $e){report($e);return back()->withErrors(['settlement'=>'Test transfer was not confirmed. Check its reference and reconcile before retrying.']);}return back()->with('success','Route test transfer submitted. No real bank payment was made.');}
    public function simulate(Request $request, Order $order, SettlementLedger $ledger)
    {
        $admin = $this->admin($request);
        $data = $request->validate(['password'=>'required|string|max:255']);
        abort_unless(Hash::check($data['password'], $admin->password), 403);
        $ledger->simulate($order, (int)$admin->id);
        return back()->with('success','Test settlement recorded. No funds were transferred.');
    }
}
