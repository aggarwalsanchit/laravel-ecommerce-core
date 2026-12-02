<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class SubscriptionReceipt {
 public function record(int $id,?int $shopId=null):object {
  $row=DB::table('shop_subscriptions as b')->join('shops as s','s.id','=','b.shop_id')->where('b.id',$id)->when($shopId!==null,fn($q)=>$q->where('b.shop_id',$shopId))->whereNotNull('b.payment_reference')->select('b.*','s.shop_name')->first();
  abort_unless($row && $row->starts_at && $row->ends_at,404);return $row;
 }
 public function filename(object $row):string{return 'subscription-receipt-'.$row->id.'.pdf';}
 public function bytes(object $row):string {
  if(!class_exists(\Dompdf\Dompdf::class))throw new \RuntimeException('PDF dependency is not installed.');
  $options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('isJavascriptEnabled',false);$options->set('defaultFont','DejaVu Sans');
  $pdf=new \Dompdf\Dompdf($options);$pdf->setPaper('A4');$pdf->loadHtml(view('pdf.subscription-receipt',compact('row'))->render(),'UTF-8');$pdf->render();return $pdf->output();
 }
 public function download(int $id,?int $shopId=null){$row=$this->record($id,$shopId);return response($this->bytes($row),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="'.$this->filename($row).'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);}
}
