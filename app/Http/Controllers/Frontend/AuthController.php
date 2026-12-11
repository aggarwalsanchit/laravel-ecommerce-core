<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash,Password,RateLimiter};
use Illuminate\Validation\Rule;
use App\Models\{User,Product,ProductRating,Country,State,Category,Brand};
class AuthController extends Controller {
 public function showLogin(){return view(\App\Services\StorefrontPages::view('frontend.auth.login'));}
 public function showRegister(){return view(\App\Services\StorefrontPages::view('frontend.auth.register'));}
 public function login(Request $r){
  $d=$r->validate(['email'=>'required|email|max:255','password'=>'required|string|max:255']);
  $key='customer-login:'.sha1(strtolower($d['email']).'|'.$r->ip());
  if(RateLimiter::tooManyAttempts($key,5) && $r->expectsJson()) return response()->json(['message'=>'Try again later.'],429);
  if(RateLimiter::tooManyAttempts($key,5)) return back()->withErrors(['email'=>'Try again later.'])->onlyInput('email');
  if(!Auth::guard('web')->attempt($d+['is_active'=>true],$r->boolean('remember'))){RateLimiter::hit($key,60);if($r->expectsJson())return response()->json(['message'=>'Invalid credentials or inactive account.'],422);return back()->withErrors(['email'=>'Invalid credentials or inactive account.'])->onlyInput('email');}
  RateLimiter::clear($key); $r->session()->regenerate(); $r->user('web')->forceFill(['last_login_at'=>now(),'last_login_ip'=>$r->ip()])->save(); \App\Services\GuestOrderAccess::claim($r->user('web')); if($r->expectsJson())return response()->json(['authenticated'=>true]);return redirect()->intended(route('frontend.account'));
 }
 public function register(Request $r){$d=$r->validate(['name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:8|max:72|confirmed']); $u=User::create($d); Auth::guard('web')->login($u); $r->session()->regenerate();$sent=\App\Services\TransactionalMail::welcome($u,'customer');$message=$sent?'Account created. Check your email to verify your address.':'Account created. Verification email could not be sent; use Resend in your profile.';if(\App\Services\StorefrontPages::active() && ($offer=\App\Services\StorefrontWelcomeOffer::find()))$message.=' Your advertised coupon code is '.$offer->code.'. Cart eligibility and minimum purchase apply.';if($r->expectsJson()){ $r->session()->flash('success',$message); return response()->json(['authenticated'=>true]); } return redirect()->route('frontend.account')->with('success',$message);}
 public function logout(Request $r){Auth::guard('web')->logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('frontend.home');}
 public function forgot(){return view(\App\Services\StorefrontPages::view('frontend.auth.forgot'));}
 public function sendReset(Request $r){$d=$r->validate(['email'=>'required|email|max:255']); try { Password::broker('users')->sendResetLink($d + ['is_active'=>true]); } catch (\Throwable $e) { report($e); }return back()->with('success','If the account exists, a reset link will be sent.');}
 public function reset(Request $r,string $token){return view(\App\Services\StorefrontPages::view('frontend.auth.reset'),['token'=>$token,'email'=>$r->query('email')]);}
 public function updateReset(Request $r){$d=$r->validate(['token'=>'required|string|max:255','email'=>'required|email|max:255','password'=>'required|string|min:8|max:72|confirmed']);$status=Password::broker('users')->reset($d+['is_active'=>true],function(User $u,string $password){$u->forceFill(['password'=>Hash::make($password),'remember_token'=>\Illuminate\Support\Str::random(60)])->save();event(new \Illuminate\Auth\Events\PasswordReset($u)); if($u->email_verified_at) try{\App\Services\TransactionalMail::send($u->email,'password_changed','Password changed','Your password was reset. If this was not you, contact support immediately.');}catch(\Throwable $e){report($e);}});return $status===Password::PASSWORD_RESET?redirect()->route('frontend.login')->with('success','Password reset.'):back()->withErrors(['email'=>'Invalid or expired reset link.']);}
}