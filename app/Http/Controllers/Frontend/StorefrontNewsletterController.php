<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Mail,URL,Validator};
use Illuminate\Support\Str;
class StorefrontNewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        $validator=Validator::make($request->only('email','consent'),['email'=>'required|email:rfc|max:254','consent'=>'accepted']);
        if($validator->fails()) return back()->withErrors(['newsletter_email'=>$validator->errors()->first()]);
        $email=Str::lower(trim($request->input('email')));
        $token=Str::random(64);
        DB::table('storefront_newsletter_subscriptions')->insertOrIgnore(['email'=>$email,'token'=>$token,'created_at'=>now(),'updated_at'=>now()]);
        $row=DB::table('storefront_newsletter_subscriptions')->where('email',$email)->first();
        if($row && (!$row->confirmed_at || $row->unsubscribed_at)) {
            $claimed=DB::table('storefront_newsletter_subscriptions')->where('id',$row->id)->where(fn($q)=>$q->whereNull('last_confirmation_at')->orWhere('last_confirmation_at','<',now()->subMinutes(10)))->update(['token'=>$token,'last_confirmation_at'=>now(),'updated_at'=>now()]);
            if($claimed) {
                $link=URL::temporarySignedRoute('frontend.storefront.newsletter.confirm',now()->addHours(24),['token'=>$token]);
                try {Mail::raw("Confirm your newsletter subscription: ".$link."\nIf you did not request this, ignore this email.",fn($m)=>$m->to($email)->subject('Confirm your newsletter subscription'));} catch(\Throwable $e) {report($e);DB::table('storefront_newsletter_subscriptions')->where('token',$token)->update(['last_confirmation_at'=>null]);}
            }
        }
        return back()->with('newsletter_status','If confirmation is needed, check your email for a subscription link.');
    }
    public function confirm(Request $request,string $token)
    {
        abort_unless($request->hasValidSignature(),403);
        $row=DB::table('storefront_newsletter_subscriptions')->where('token',$token)->first();abort_unless($row,404);
        if($request->isMethod('get')) return response()->view('storefront.sections.newsletter_result',['message'=>'Confirm your newsletter subscription','unsubscribeUrl'=>null,'confirmAction'=>$request->fullUrl(),'confirmLabel'=>'Confirm subscription']);
        // Rotate confirmation token so an old signed confirmation cannot reactivate after unsubscribe.
        $newToken=Str::random(64);
        abort_unless(DB::table('storefront_newsletter_subscriptions')->where('token',$token)->update(['token'=>$newToken,'confirmed_at'=>now(),'unsubscribed_at'=>null,'updated_at'=>now()]),404);
        $link=URL::signedRoute('frontend.storefront.newsletter.unsubscribe',['token'=>$newToken]);
        try {Mail::raw('You are subscribed. Unsubscribe at any time: '.$link,fn($m)=>$m->to($row->email)->subject('Newsletter subscription confirmed'));}catch(\Throwable $e){report($e);}
        return response()->view('storefront.sections.newsletter_result',['message'=>'Your subscription is confirmed.','unsubscribeUrl'=>$link]);
    }
    public function unsubscribe(Request $request,string $token)
    {
        abort_unless($request->hasValidSignature(),403);
        if($request->isMethod('get')) return response()->view('storefront.sections.newsletter_result',['message'=>'Unsubscribe from our newsletter','unsubscribeUrl'=>null,'confirmAction'=>$request->fullUrl(),'confirmLabel'=>'Unsubscribe']);
        DB::table('storefront_newsletter_subscriptions')->where('token',$token)->update(['unsubscribed_at'=>now(),'updated_at'=>now()]);
        return response()->view('storefront.sections.newsletter_result',['message'=>'You are unsubscribed.','unsubscribeUrl'=>null]);
    }
}
