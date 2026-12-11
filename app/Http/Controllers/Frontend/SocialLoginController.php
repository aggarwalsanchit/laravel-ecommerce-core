<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\{GuestOrderAccess,TransactionalMail};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Schema};
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialLoginController extends Controller
{
    public static function enabled(string $provider): bool
    {
        if (!in_array($provider,['google','facebook'],true) || !class_exists(Socialite::class)) return false;
        foreach (['client_id','client_secret','redirect'] as $field) if (!is_string(config("services.$provider.$field")) || trim(config("services.$provider.$field"))==='') return false;
        $url=parse_url(config("services.$provider.redirect"));
        if (!$url || !in_array($url['scheme']??'', ['https','http'],true) || (app()->environment('production') && $url['scheme']!=='https')) return false;
        return Schema::hasTable('customer_social_identities');
    }
    public function start(Request $request,string $provider)
    {
        abort_unless(self::enabled($provider),404);
        abort_if($request->user('web'),403);
        return $this->begin($request,$provider,null);
    }
    public function link(Request $request,string $provider)
    {
        abort_unless(self::enabled($provider),404);
        $user=$request->user('web'); abort_unless($user && $user->is_active,403);
        $request->validate(['password'=>'required|string|max:255|current_password:web']);
        return $this->begin($request,$provider,(int)$user->id);
    }
    private function begin(Request $request,string $provider,?int $userId)
    {
        $reviewSlug=null;
        if ($userId===null && $request->filled('review_product')) {
            $request->validate(['review_product'=>'required|string|max:255']);
            $reviewSlug=\App\Models\Product::where('slug',$request->query('review_product'))->value('slug');
        }
        $request->session()->put('customer_social_flow',['provider'=>$provider,'user_id'=>$userId,'expires'=>now()->addMinutes(10)->timestamp,'review_slug'=>$reviewSlug,'auth_purpose'=>$request->query('auth_purpose')==='offer'?'offer':'review']);
        // Socialite's normal stateful OAuth flow; never use stateless().
        return Socialite::driver($provider)->redirect();
    }
    public function callback(Request $request,string $provider)
    {
        abort_unless(self::enabled($provider),404);
        $flow=$request->session()->pull('customer_social_flow');
        $actor=$request->user('web');
        $back=route($actor?'frontend.storefront.account.settings':'frontend.storefront.login');
        if (!is_array($flow) || ($flow['provider']??null)!==$provider || ($flow['expires']??0)<now()->timestamp || ($flow['user_id']??null)!==($actor?(int)$actor->id:null)) return redirect()->to($back)->withErrors(['social'=>'Sign-in request expired. Please start again.']);
        $reviewUrl=null;
        if (!$actor && !empty($flow['review_slug'])) {
            $reviewUrl=route('frontend.storefront.products.show',['product'=>$flow['review_slug']]);
            $back=$reviewUrl.(($flow['auth_purpose']??null)==='offer'?'#sf-offer-login':'#sf-review-login');
        }
        try {
            $driver=Socialite::driver($provider);
            if ($provider==='facebook') $driver->fields(['name','email']);
            $profile=$driver->user(); // validates OAuth state
            $subject=(string)$profile->getId(); $email=strtolower(trim((string)$profile->getEmail()));
            if ($subject==='' || strlen($subject)>191) throw new \DomainException('Invalid social account.');
            $raw=$profile->getRaw();
            $verified=$provider==='google' && in_array($raw['email_verified']??$raw['verified_email']??false,[true,1,'true','1'],true);
            $created=false;
            $user=DB::transaction(function()use($subject,$email,$verified,$profile,$provider,$actor,&$created){
                $identity=DB::table('customer_social_identities')->where('provider',$provider)->where('subject',$subject)->lockForUpdate()->first();
                if ($actor) {
                    $user=User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                    if (!$user->is_active || ($identity && (int)$identity->user_id!==(int)$user->id)) throw new \DomainException('This social account cannot be linked.');
                    $existing=DB::table('customer_social_identities')->where('user_id',$user->id)->where('provider',$provider)->first();
                    if ($existing && $existing->subject!==$subject) throw new \DomainException('A different account is already linked for this provider.');
                    if (!$identity) DB::table('customer_social_identities')->insert(['user_id'=>$user->id,'provider'=>$provider,'subject'=>$subject,'created_at'=>now(),'updated_at'=>now()]);
                    return $user;
                }
                if ($identity) {
                    $user=User::whereKey($identity->user_id)->lockForUpdate()->firstOrFail();
                    if (!$user->is_active) throw new \DomainException('Account unavailable.');
                    return $user;
                }
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>255) throw new \DomainException('The provider must supply an email address.');
                // Never link an existing account just because emails match.
                if (User::whereRaw('LOWER(email) = ?',[$email])->exists()) throw new \DomainException('Sign in with your existing password and link this provider from Account settings.');
                // Do not create an account that reserves an unverified email address.
                if (!$verified) throw new \DomainException('Register with email and password, then link this provider in Account settings.');
                $name=Str::limit(trim((string)$profile->getName()) ?: 'Customer',255,'');
                $user=User::create(['name'=>$name,'email'=>$email,'password'=>Str::random(64)]);
                // Only a verified Google email permits direct registration.
                if ($verified) $user->forceFill(['email_verified_at'=>now()])->save();
                DB::table('customer_social_identities')->insert(['user_id'=>$user->id,'provider'=>$provider,'subject'=>$subject,'created_at'=>now(),'updated_at'=>now()]);
                $created=true; return $user;
            },3);
        } catch (\DomainException $e) {return redirect()->to($back)->withErrors(['social'=>$e->getMessage()]);}
        catch (\Throwable $e) { // Avoid logging OAuth codes, tokens or provider response bodies.
            return redirect()->to($back)->withErrors(['social'=>'Social sign-in could not be completed. Please try again.']);
        }
        if ($actor) return redirect()->to($back)->with('success',ucfirst($provider).' account linked.');
        $user->refresh();
        abort_unless($user->is_active,403);
        Auth::guard('web')->login($user); $request->session()->regenerate();
        $user->forceFill(['last_login_at'=>now(),'last_login_ip'=>$request->ip()])->save();
        if ($created) {try {TransactionalMail::welcome($user,'customer');}catch(\Throwable $e){/* Verification can be resent from profile. */}}
        GuestOrderAccess::claim($user);
        if ($reviewUrl) {
            $request->session()->forget('url.intended');
            return redirect()->to($reviewUrl.(($flow['auth_purpose']??null)==='offer'?'':'#sf-write-review'));
        }
        return redirect()->intended(route('frontend.storefront.account'));
    }
}
