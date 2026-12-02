<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
/** Bounded financial reports. These do not represent a bank payout or tax invoice. */
class FinancialStatementPdf {
 public function download(Request $r,?int $shop,string $kind){
  abort_unless(class_exists(\Dompdf\Dompdf::class),503,'PDF renderer not installed.');
  $d=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from']);
  $from=\Illuminate\Support\Carbon::parse($d['from']??now()->subDays(29)->toDateString())->startOfDay();
  $to=\Illuminate\Support\Carbon::parse($d['to']??now()->toDateString())->endOfDay();
  abort_if($to->lt($from)||$from->diffInDays($to)>366,422,'Choose a period no longer than 366 days.');
  $ledger=app(SettlementLedger::class);
  $q=$kind==='settlements'?$ledger->query($shop):DB::table('payment_billing_snapshots as b')->join('orders as o','o.id','=','b.order_id')->join('shops as s','s.id','=','o.shop_id')->when($shop!==null,fn($q)=>$q->where('o.shop_id',$shop))->select('o.order_number','s.shop_name','o.currency','o.payment_status','o.status','o.grand_total','o.paid_amount','b.billing_model','b.commission_paise','b.seller_paise');
  $rows=$q->whereBetween('o.created_at',[$from,$to])->orderBy('o.id')->limit(501)->get();
  abort_if($rows->count()>500,422,'More than 500 orders. Select a shorter date range or use CSV.');
  $options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('isJavascriptEnabled',false);$options->set('defaultFont','DejaVu Sans');
  $pdf=new \Dompdf\Dompdf($options);$pdf->setPaper('A4','landscape');$pdf->loadHtml(view('pdf.financial-statement',compact('rows','from','to','kind','ledger'))->render(),'UTF-8');$pdf->render();
  return response($pdf->output(),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="'.$kind.'-statement.pdf"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
}
