<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class NotificationRealtime {
 public static function enabled(): bool {
  return config('notification_realtime.enabled') && class_exists(\Pusher\Pusher::class) && config('notification_realtime.key') && config('notification_realtime.secret') && config('notification_realtime.app_id');
 }
 public static function channel(string $type, int $id): string {
  return 'private-notifications.'.hash_hmac('sha256', $type.'|'.$id, config('app.key'));
 }
 public static function client(): \Pusher\Pusher {
  return new \Pusher\Pusher(config('notification_realtime.key'),config('notification_realtime.secret'),config('notification_realtime.app_id'),[
   'host'=>config('notification_realtime.host'),'port'=>config('notification_realtime.port'),'scheme'=>config('notification_realtime.scheme'),'useTLS'=>config('notification_realtime.scheme')==='https','timeout'=>2,
  ]);
 }
 public static function changed(string $type,int $id): void {
  if (!self::enabled()) return;
  DB::afterCommit(static function() use($type,$id){
   try { self::client()->trigger(self::channel($type,$id),'notifications.changed', ['refresh'=>true]); }
   catch (\Throwable $e) { report($e); }
  });
 }
}
