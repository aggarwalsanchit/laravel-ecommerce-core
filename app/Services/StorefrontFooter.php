<?php
namespace App\Services;

final class StorefrontFooter
{
    public static function socialUrl(mixed $value): ?string
    {
        if (!is_string($value) || !filter_var($value,FILTER_VALIDATE_URL)) return null;
        $parts=parse_url($value);
        if (!$parts || !in_array(strtolower($parts['scheme']??''),['http','https'],true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return null;
        return $value;
    }

    public static function instagramUrl(mixed $value): ?string
    {
        $url=self::socialUrl($value);
        if (!$url) return null;
        $host=strtolower((string)parse_url($url,PHP_URL_HOST));
        return in_array($host,['instagram.com','www.instagram.com'],true)?$url:null;
    }

    public function data($settings): array
    {
        $sfFooterPages=\App\Models\CmsPage::where('is_published',true)->pluck('slug')->all();
        $sfFooterCms=static function(array $slugs) use ($sfFooterPages) {foreach($slugs as $slug){if(in_array($slug,$sfFooterPages,true))return route('frontend.storefront.pages.show',$slug);}return null;};
        $sfFooterUrl=static fn($name,$args=[])=>\App\Services\StorefrontPages::route($name,$args);
        $sfFooterLinks=[
            'Shipping & Delivery Policy'=>$sfFooterCms(['shipping-policy']), 'Return & Refund Policy'=>$sfFooterCms(['return-refund-policy']), 'Cookie Policy'=>$sfFooterCms(['cookie-policy']), 'Grievance Redressal'=>$sfFooterCms(['grievance-policy']), 'Ranking and Promotions'=>$sfFooterCms(['ranking-policy']), 'Cancellation Policy'=>$sfFooterCms(['cancellation-policy']), 'Exchange Policy'=>$sfFooterCms(['exchange-policy']), 'Seller Policy'=>$sfFooterCms(['seller-policy']), 'Commission Policy'=>$sfFooterCms(['commission-policy']), 'Shipping'=>$sfFooterCms(['shipping-policy','shipping']), 'Shop by Brand'=>$sfFooterUrl('frontend.products.index'), 'Track order'=>$sfFooterUrl('frontend.guest.orders'),
            'Terms & Conditions'=>$sfFooterCms(['terms-and-conditions','terms-of-service','terms']), 'Size Guide'=>$sfFooterCms(['size-guide']),
            'My Wishlist'=>$sfFooterUrl(auth('web')->check()?'frontend.wishlist':'frontend.login'), 'Wishlist'=>$sfFooterUrl(auth('web')->check()?'frontend.wishlist':'frontend.login'),
            'About Us'=>route('frontend.storefront.about'), 'Term & Policy'=>$sfFooterCms(['privacy-policy','terms-and-conditions']), 'Help Center'=>$sfFooterUrl('frontend.faqs'),
            'News & Blog'=>$sfFooterCms(['blog','news']), 'Refunds'=>$sfFooterCms(['return-refund-policy','refund-policy','return-policy']), 'Careers'=>$sfFooterCms(['careers']),
            'Terms of Service'=>$sfFooterCms(['terms-and-conditions','terms-of-service','terms']), 'Terms of Services'=>$sfFooterCms(['terms-and-conditions','terms-of-service','terms']), 'Privacy Policy'=>$sfFooterCms(['privacy-policy']),
            'Help & FAQs'=>$sfFooterUrl('frontend.faqs'), 'Factory'=>$sfFooterCms(['factory']), 'My Account'=>$sfFooterUrl(auth('web')->check()?'frontend.account':'frontend.login'),
            'My Cart'=>$sfFooterUrl('frontend.cart.index'), 'Book list'=>$sfFooterUrl('frontend.products.index'), 'Sale OFF'=>$sfFooterUrl('frontend.products.index',['sale'=>1]),
            'After-sales protections'=>$sfFooterCms(['return-refund-policy','refund-policy']), 'Check order status'=>$sfFooterUrl('frontend.guest.orders'), 'Login'=>$sfFooterUrl('frontend.login'), 'Register'=>$sfFooterUrl('frontend.register'), 'FAQs'=>$sfFooterUrl('frontend.faqs'),
        ];
        $sfFooterOnline=app(\App\Services\PaymentPreferences::class)->allows('razorpay') && (bool)config('razorpay.enabled') && !empty(config('razorpay.secret')) && \App\Services\PhaseOneGatewayPolicy::permits(app()->environment(),(bool)config('release.hosted_demo'),(string)config('razorpay.key'));
        $sfFooterSocial=static fn($value)=>self::socialUrl($value);
        // Some original footer conditions use HTML-escaped labels.
        foreach ($sfFooterLinks as $label=>$url) {
            $sfFooterLinks[htmlspecialchars($label, ENT_QUOTES, 'UTF-8')]=$url;
        }
        $siteName=trim((string)($settings->website_name ?? '')) ?: config('app.name');
        $sfFooterMethods=StorefrontPaymentDisplay::methods();
        return compact('sfFooterMethods','sfFooterLinks','sfFooterOnline','sfFooterSocial','siteName');
    }
}
