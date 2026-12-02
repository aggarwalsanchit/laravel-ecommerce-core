<?php
namespace App\Services;
use App\Models\Order;
/** Document from recorded order data, not a statutory tax invoice. */
class OrderReceipt {
 public static function filename(Order $order):string {return 'order-'.preg_replace('/[^a-zA-Z0-9_-]/','-',(string)$order->order_number).'.pdf';}
 public function bytes(Order $order):string {
  if(!class_exists(\Dompdf\Dompdf::class))throw new \RuntimeException('Install dompdf/dompdf before enabling order PDFs.');
  $order->loadMissing(['items','shippingAddress','billingAddress','payments','shop']);
  $options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('isJavascriptEnabled',false);$options->set('defaultFont','DejaVu Sans');
  $pdf=new \Dompdf\Dompdf($options);$pdf->setPaper('A4','portrait');
  $pdf->loadHtml(view('pdf.order-receipt',['order'=>$order])->render(),'UTF-8');$pdf->render();return $pdf->output();
 }
 public function download(Order $order){return response($this->bytes($order),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="'.self::filename($order).'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);}
}
