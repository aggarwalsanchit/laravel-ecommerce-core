<?php
namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GuestOrderAccess;
use App\Services\TransactionalMail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

final class StorefrontCheckoutEmailController extends Controller
{
    private const CHALLENGE = 'sf_account_checkout_email';

    public function send(Request $request)
    {
        $user = $request->user('web');
        abort_unless($user && $user->is_active, 403);
        if ($user->email_verified_at) return response()->json(['message'=>'Email verified.', 'verified'=>true]);
        $key = 'sf-account-email-send:'.$user->id;
        $previous = $request->session()->get(self::CHALLENGE);
        if (RateLimiter::tooManyAttempts($key, 3) || (($previous['sent'] ?? 0) > time()-60)) {
            return response()->json(['message'=>'Please wait before requesting another code.'], 429);
        }
        RateLimiter::hit($key, 600);
        $code = (string) random_int(100000, 999999);
        try {
            TransactionalMail::send($user->email, 'guest_otp', 'Verify your checkout email', 'Enter this code to verify your account email at checkout.', null, null, $code, 'This code expires in 10 minutes. Never share it.');
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message'=>'Unable to send a verification code. Please try again later.'], 503);
        }
        $request->session()->put(self::CHALLENGE, ['id'=>(int)$user->id, 'email'=>$user->email, 'hash'=>hash_hmac('sha256',$code,config('app.key')), 'sent'=>time(), 'expires'=>time()+600, 'attempts'=>0]);
        return response()->json(['message'=>'Verification code sent.']);
    }

    public function verify(Request $request)
    {
        $user = $request->user('web');
        abort_unless($user && $user->is_active, 403);
        if ($user->email_verified_at) return response()->json(['message'=>'Email verified.', 'verified'=>true]);
        $data = $request->validate(['code'=>'required|string|digits:6']);
        $challenge = $request->session()->get(self::CHALLENGE);
        $key = 'sf-account-email-verify:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 10) || !is_array($challenge) || $challenge['id'] !== (int)$user->id || $challenge['email'] !== $user->email || $challenge['expires'] <= time() || $challenge['attempts'] >= 5) {
            return response()->json(['message'=>'Request a new verification code or try again later.'], 422);
        }
        RateLimiter::hit($key, 600);
        $challenge['attempts']++;
        $request->session()->put(self::CHALLENGE, $challenge);
        if (!hash_equals($challenge['hash'], hash_hmac('sha256',$data['code'],config('app.key')))) {
            return response()->json(['message'=>'Incorrect verification code.'], 422);
        }
        $verifiedUser = DB::transaction(function () use ($user, $challenge) {
            $fresh = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($fresh->is_active && $fresh->email === $challenge['email'], 403);
            if (!$fresh->email_verified_at) {
                $fresh->forceFill(['email_verified_at'=>now()])->save();
                return $fresh;
            }
            return null;
        });
        $request->session()->forget(self::CHALLENGE);
        if ($verifiedUser) {
            event(new Verified($verifiedUser));
            GuestOrderAccess::claim($verifiedUser);
        }
        return response()->json(['message'=>'Email verified.', 'verified'=>true]);
    }
}
