<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class BillingReports {
 public static function cell($value):string {$s=(string)$value;return preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/',$s)?"'".$s:$s;}
 public function commission(?int $shopId=null){
  $query=DB::table('payment_billing_snapshots as b')->join('orders as o','o.id','=','b.order_id')->join('shops as s','s.id','=','o.shop_id')->when($shopId!==null,fn($q)=>$q->where('o.shop_id',$shopId))->select('b.order_id','o.order_number','o.shop_id','s.shop_name','o.currency','o.status','o.payment_status','b.billing_model','b.subscription_id','b.commission_rate','b.commission_paise','b.seller_paise','b.created_at');
  return response()->streamDownload(function()use($query){$out=fopen('php://output','w');fputcsv($out,['Order ID','Order number','Shop ID','Shop name','Currency','Order status','Payment status','Billing model','Subscription ID','Commission rate (%)','Original commission (paise)','Original seller allocation (paise)','Snapshot date'],',','"','');$query->chunkById(500,function($rows)use($out){foreach($rows as $row)fputcsv($out,array_map([self::class,'cell'],(array)$row),',','"','');},'b.order_id','order_id');fclose($out);},'commission-snapshots.csv',['Content-Type'=>'text/csv','Cache-Control'=>'private, no-store']);
 }
}
