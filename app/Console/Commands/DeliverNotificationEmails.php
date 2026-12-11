<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class DeliverNotificationEmails extends Command {
 protected $signature='notifications:deliver-emails';
 protected $description='Process durable notification email outbox with bounded retries';
 public function handle():int {
  if(!config('order_notifications.email_enabled'))return self::SUCCESS;
  $table=fn()=>DB::table('notification_email_deliveries');
  // An interrupted SMTP send has an unknown outcome. Never automatically reclaim it.
  $stale=$table()->where('status','sending')->where('updated_at','<=',now()->subHour())->count();
  if($stale) $this->warn("$stale interrupted or long-running deliveries require manual investigation.");
  $table()->where('status','pending')->where('attempts','>=',4)->update(['status'=>'failed','updated_at'=>now()]);
  $lastSend = null;
  foreach($table()->where('status','pending')->where('attempts','<',4)->where('available_at','<=',now())->orderBy('available_at')->orderBy('id')->limit(config('order_notifications.batch_limit',15))->get() as $row){
   if(!$table()->where('id',$row->id)->where('status','pending')->where('attempts',$row->attempts)->where('available_at','<=',now())->update(['status'=>'sending','attempts'=>DB::raw('attempts + 1'),'updated_at'=>now()]))continue;
   $attempt=(int)$row->attempts+1;
   $owned=fn()=>$table()->where('id',$row->id)->where('status','sending')->where('attempts',$attempt);
   try {
    $args=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);
    $job=match($row->kind){'order'=>new \App\Jobs\SendOrderNotificationEmail(...$args),'guest_order'=>new \App\Jobs\SendGuestOrderEmail(...$args),'business'=>new \App\Jobs\SendBusinessAlertEmail(...$args),default=>throw new \LogicException('Unknown delivery kind')};
   }catch(\Throwable $e){report($e);$owned()->update(['status'=>'failed','updated_at'=>now()]);continue;}
   if ($lastSend !== null) {
    $remaining = (int)config('order_notifications.interval_ms',1500)*1000 - (int)((microtime(true)-$lastSend)*1000000);
    if ($remaining > 0) usleep($remaining);
   }
   $lastSend = microtime(true);
   try {$sent=$job->handle();}
   catch(\Throwable $e){
    report($e);
    // Only retry explicit SMTP temporary negative responses. Other failures may have accepted the message.
    $temporary=$e instanceof \Symfony\Component\Mailer\Exception\UnexpectedResponseException && (in_array((int)$e->getCode(),[421,450,451,452],true) || ((int)$e->getCode()===550 && preg_match('/too many emails per second|rate limit exceeded|sending rate exceeded/i',$e->getMessage())));
    $retry=$temporary && $attempt<4;
    $owned()->update(['status'=>$retry?'pending':'failed','available_at'=>$retry?now()->addSeconds([60,300,900][$attempt-1]):now(),'updated_at'=>now()]);
    if ($temporary) { $this->warn('SMTP temporarily rejected a delivery; remaining messages stay queued.'); break; }
    continue;
   }
   // Keep sending if recording the result fails; do not resend an ambiguous delivery.
   $owned()->update(['status'=>$sent?'sent':'skipped','updated_at'=>now()]);
  }
  return self::SUCCESS;
 }
}
