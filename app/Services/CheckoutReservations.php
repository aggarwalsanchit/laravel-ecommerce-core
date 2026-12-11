<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
/** Logical holds, not inventory movements. All checkout writers must lock stock first. */
class CheckoutReservations {
 public static function held(int $product,?int $variant,bool $lock=false):int {
  $q=DB::table('checkout_stock_reservations')->where('product_id',$product)->where('variant_key',$variant??0);
  return $lock ? (int)$q->lockForUpdate()->get(['quantity'])->sum('quantity') : (int)$q->sum('quantity');
 }
 /** Caller must hold the product row lock, shared with checkout. */
 public static function assertProductEditable(int $product):void {
  if(DB::transactionLevel()<1)throw new \LogicException('Product edit requires transaction');
  if(DB::table('checkout_stock_reservations')->where('product_id',$product)->lockForUpdate()->first())
   throw \Illuminate\Validation\ValidationException::withMessages(['product'=>'This product has an unresolved checkout stock reservation. Complete payment reconciliation before editing it.']);
 }
 public function hold(string $attempt,array $line):void {
  if(!$line['tracked'])return;
  if(DB::transactionLevel()<1)throw new \LogicException('Stock hold requires transaction');
  $key=['attempt_id'=>$attempt,'product_id'=>$line['id'],'variant_key'=>$line['variant_id']??0];
  // The caller holds the product/variant row lock and has checked available stock.
  $row=DB::table('checkout_stock_reservations')->where($key)->first();
  if($row)DB::table('checkout_stock_reservations')->where($key)->increment('quantity',$line['qty']);
  else DB::table('checkout_stock_reservations')->insert($key+['quantity'=>$line['qty'],'created_at'=>now()]);
 }
 public function release(string $attempt):void {if(DB::transactionLevel()<1)throw new \LogicException('Release requires transaction');DB::table('checkout_stock_reservations')->where('attempt_id',$attempt)->delete();}
}
