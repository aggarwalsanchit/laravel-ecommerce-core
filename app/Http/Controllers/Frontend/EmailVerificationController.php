<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{URL,Mail};
class EmailVerificationController extends Controller {
 public function send(Request $r){$u=$r->user('web');abort_unless($u && $u->is_active,403);if($u->email_verified_at)return back()->with('success','Email already verified.');$url=URL::temporarySignedRoute('frontend.email.verify',now()->addMinutes(60),['id'=>$u->id,'hash'=>sha1($u->email)]);try{\App\Services\TransactionalMail::verification($u,'customer');}catch(\Throwable $e){report($e);return back()->withErrors(['email'=>'Unable to send verification email. Try again later.']);}return back()->with('success','Verification link sent.');}
 public function verify(Request $r,int $id,string $hash){$u=$r->user('web');abort_unless($u && $u->is_active && (int)$u->id===$id && hash_equals(sha1($u->email),$hash),403);if(!$u->email_verified_at){$u->forceFill(['email_verified_at'=>now()])->save();event(new \Illuminate\Auth\Events\Verified($u));}$count=\App\Services\GuestOrderAccess::claim($u);return redirect()->route('frontend.orders.index')->with('success','Email verified. '.$count.' eligible guest orders linked.');}
}
