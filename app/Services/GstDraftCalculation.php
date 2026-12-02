<?php
namespace App\Services;
/** Arithmetic only, for an explicitly supplied tax-exclusive base and reviewed rate. No tax policy inference. */
final class GstDraftCalculation {
 public static function split(int $basePaise,int $rateBasisPoints,string $supply):array {
  if($basePaise<0||$basePaise>999999999999||$rateBasisPoints<0||$rateBasisPoints>10000||!in_array($supply,['cgst_sgst','cgst_utgst','igst'],true))throw new \InvalidArgumentException('Invalid draft calculation inputs.');
  $tax=intdiv($basePaise*$rateBasisPoints+5000,10000);$central=$supply==='igst'?0:intdiv($tax,2);$regional=$supply==='igst'?0:$tax-$central;
  return ['base'=>$basePaise,'cgst'=>$central,'sgst'=>$supply==='cgst_sgst'?$regional:0,'utgst'=>$supply==='cgst_utgst'?$regional:0,'igst'=>$supply==='igst'?$tax:0,'tax'=>$tax,'total'=>$basePaise+$tax];
 }
}
