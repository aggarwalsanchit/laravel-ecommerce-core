<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Services\TransactionalMail;
class PanelEmailVerificationController extends Controller {
 private function panel(Request $r):string {return $r->routeIs('admin.*')?'admin':'vendor';}
 public function send(Request $r){$panel=$this->panel($r);$actor=$r->user($panel);abort_unless($actor && $actor->is_active,403);if($actor->email_verified_at)return back()->with('success','Email already verified.');$sent=TransactionalMail::welcome($actor,$panel);return back()->with($sent?'success':'error',$sent?'Verification email sent.':'Email could not be sent. Check the mail configuration.');}
 public function verify(Request $r,int $id,string $hash){$panel=$this->panel($r);$actor=$r->user($panel);abort_unless($actor && $actor->is_active && (int)$actor->id===$id && hash_equals(sha1($actor->email),$hash),403);if(!$actor->email_verified_at)$actor->forceFill(['email_verified_at'=>now()])->save();return redirect()->route($panel.'.dashboard')->with('success','Your email address is verified.');}
}
