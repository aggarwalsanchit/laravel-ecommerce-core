<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use App\Services\VendorPhoneVerification as Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
class VendorPhoneController extends Controller {
    private function owner() {
        abort_unless(config('vendor_phone.enabled') && config('vendor_phone.api_key'),503,'Phone verification is not configured.');
        $v=auth('vendor')->user();
        abort_unless($v && $v->is_active && $v->is_owner && $v->shop && ((in_array($v->shop->account_status,['pending','rejected'],true) && $v->can('complete_profile')) || ($v->shop->isVerified() && $v->can('manage_store_settings'))),403);
        return $v;
    }
    private function api(string $method,array $data) {
        return Http::asJson()->acceptJson()->connectTimeout(5)->timeout(15)->post('https://identitytoolkit.googleapis.com/v1/accounts:'.$method.'?'.http_build_query(['key'=>config('vendor_phone.api_key')]),$data);
    }
    public function send(Request $request) {
        $v=$this->owner();
        $data=$request->validate(['phone'=>'required|regex:/^\+91[6-9][0-9]{9}$/D','captcha'=>'required|string|max:8192']);
        $key='vendor-phone-send:'.$v->id;
        if (RateLimiter::tooManyAttempts($key,1)) return response()->json(['message'=>'Wait 60 seconds before requesting another code.'],429);
        $numberKey='vendor-phone-number:'.Phone::digest($data['phone']);
        if (RateLimiter::tooManyAttempts($numberKey,3)) return response()->json(['message'=>'Mobile resend limit reached. Verification remains pending.'],429);
        if (!Phone::reserve()) return response()->json(['message'=>'Daily verification allowance reached. Verification remains pending.'],429);
        RateLimiter::hit($key,60); RateLimiter::hit($numberKey,86400);
        $request->session()->forget('vendor_phone_challenge');
        try { $response=$this->api('sendVerificationCode',['phoneNumber'=>$data['phone'],'recaptchaToken'=>$data['captcha']]); } catch (\Throwable $e) { return response()->json(['message'=>'SMS service temporarily unavailable.'],503); }
        if (!$response->successful() || !is_string($response->json('sessionInfo'))) return response()->json(['message'=>'Firebase could not send the code. Check Phone Auth, reCAPTCHA and billing configuration.'],422);
        $request->session()->put('vendor_phone_challenge',['owner'=>(int)$v->id,'shop'=>(int)$v->shop_id,'phone'=>$data['phone'],'session'=>$response->json('sessionInfo'),'expires'=>time()+300,'attempts'=>0]);
        return response()->json(['message'=>'Verification code sent.']);
    }
    public function confirm(Request $request) {
        $v=$this->owner();
        $data=$request->validate(['phone'=>'required|regex:/^\+91[6-9][0-9]{9}$/D','code'=>'required|regex:/^[0-9]{6}$/D']);
        $c=$request->session()->get('vendor_phone_challenge');
        if (!$c || $c['owner']!==(int)$v->id || $c['shop']!==(int)$v->shop_id || $c['phone']!==$data['phone'] || $c['expires']<time() || $c['attempts']>=5) return response()->json(['message'=>'Request a new verification code.'],422);
        $c['attempts']++; $request->session()->put('vendor_phone_challenge',$c);
        try { $response=$this->api('signInWithPhoneNumber',['sessionInfo'=>$c['session'],'code'=>$data['code']]); } catch (\Throwable $e) { return response()->json(['message'=>'SMS service temporarily unavailable.'],503); }
        if (!$response->successful() || $response->json('phoneNumber')!==$data['phone'] || !$response->json('idToken')) return response()->json(['message'=>'Code incorrect or expired.'],422);
        DB::table('vendor_phone_verifications')->updateOrInsert(['shop_id'=>$v->shop_id],['phone_digest'=>Phone::digest($data['phone']),'verified_at'=>now()]);
        $request->session()->forget('vendor_phone_challenge');
        return response()->json(['message'=>'Mobile number verified.']);
    }
}
