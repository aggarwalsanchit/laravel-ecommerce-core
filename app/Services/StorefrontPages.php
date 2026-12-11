<?php
namespace App\Services;
use Illuminate\Support\Facades\{Route,View};

final class StorefrontPages
{
    public static function active(): bool
    {
        return config('storefront.enabled') && request()->is('storefront','storefront/*') && View::exists('storefront.pages.cart.index');
    }
    public static function view(string $name): string
    {
        $candidate = 'storefront.pages.'.substr($name, strlen('frontend.'));
        return self::active() && str_starts_with($name,'frontend.') && View::exists($candidate) ? $candidate : $name;
    }
    public static function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        if (config('storefront.enabled') && str_starts_with($name,'frontend.') && !str_starts_with($name,'frontend.storefront.')) {
            $candidate = 'frontend.storefront.'.substr($name,9);
            if (Route::has($candidate)) $name = $candidate;
        }
        return route($name,$parameters,$absolute);
    }
    public static function redirectPath(string $path): ?string
    {
        if ($path === '/') return '/storefront';
        if (preg_match('~^/(?:cart|checkout|account|orders|guest-orders|wishlist|compare|notifications|notification-preferences|login|register|forgot-password|reset-password|faqs|pages)(?:/|$)~D',$path)) return '/storefront'.$path;
        if ($path==='/products' || preg_match('~^/(?:products|shops)/[^/]+$~D',$path)) return '/storefront'.$path;
        return null;
    }
    public static function redirectResponse($response, \Illuminate\Http\Request $request): void
    {
        if (!$response instanceof \Symfony\Component\HttpFoundation\RedirectResponse || !self::active()) return;
        $url=$response->getTargetUrl(); $parts=parse_url($url);
        if (!$parts || isset($parts['user']) || isset($parts['pass'])) return;
        if (isset($parts['host']) && (strtolower($parts['host'])!==strtolower($request->getHost()) || ($parts['port']??(($parts['scheme']??'')==='https'?443:80))!==$request->getPort() || ($parts['scheme']??'')!==$request->getScheme())) return;
        if (!isset($parts['host']) && !str_starts_with($url,'/')) return;
        parse_str($parts['query']??'', $query);
        if (array_key_exists('signature',$query)) return; // never rewrite signed email URLs
        $path=self::redirectPath($parts['path']??'');
        if ($path!==null) $response->setTargetUrl($request->getSchemeAndHttpHost().$path.(isset($parts['query'])?'?'.$parts['query']:'').(isset($parts['fragment'])?'#'.$parts['fragment']:''));
    }
}
