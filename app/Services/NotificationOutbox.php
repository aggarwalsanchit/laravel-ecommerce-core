<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class NotificationOutbox {
 public static function add(string $kind,array $payload, ?string $eventKey=null):void {
  $id=(string)Str::uuid();
  if ($eventKey !== null) {
   $hash=hash('sha256','notification-outbox:v1:'.$kind.':'.$eventKey);
   $id=substr($hash,0,8).'-'.substr($hash,8,4).'-5'.substr($hash,13,3).'-8'.substr($hash,17,3).'-'.substr($hash,20,12);
  }
  $row=['id'=>$id,'kind'=>$kind,'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'status'=>'pending','available_at'=>now(),'created_at'=>now(),'updated_at'=>now()];
  if ($eventKey === null) DB::table('notification_email_deliveries')->insert($row);
  else DB::table('notification_email_deliveries')->upsert([$row],['id'],['id']);
 }
}
