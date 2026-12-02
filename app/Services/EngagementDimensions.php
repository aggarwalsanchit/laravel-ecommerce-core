<?php
namespace App\Services;
/** Pure rules, shared by live collection and historical rollups. */
final class EngagementDimensions {
 public static function selections(?int $oldColor,?int $oldSize,?int $newColor,?int $newSize):array {
  $events=['variant_select'];if($newColor!==null && $oldColor!==$newColor)$events[]='color_select';if($newSize!==null && $oldSize!==$newSize)$events[]='size_select';return $events;
 }
 public static function labels(array $dimensions,?string $platform):array {
  $out=['all'=>['All activity']];foreach(['product','brand','category','variant','color','size','attribute'] as $key){$values=$dimensions[$key]??[];if(!is_array($values))continue;foreach($values as $label){if(is_string($label)&&$label!=='')$out[$key][]=$label;}if(isset($out[$key]))$out[$key]=array_values(array_unique($out[$key]));}
  if($platform!==null && $platform!=='')$out['platform']=[$platform];return $out;
 }
 public static function key(string $dimension,string $label):string {
  // Keep catalog IDs stable across renames. Attribute values in older events have only text labels.
  $identity=in_array($dimension,['product','brand','category','variant','color','size'],true)&&preg_match('/^([0-9]+): /',$label,$m)?$m[1]:$label;
  return hash('sha256',$identity);
 }
 public static function cartDelta(int $before,int $after):?array {return $before===$after?null:[$after>$before?'cart_qty_increase':'cart_qty_decrease',abs($after-$before)];}
}
