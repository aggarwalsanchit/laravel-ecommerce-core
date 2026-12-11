<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class SecurityHeaders {
    public function handle(Request $request, Closure $next): Response {
        return self::apply($request, $next($request));
    }
    public static function apply(Request $request, Response $response): Response {
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', $request->is('guest-orders','guest-orders/*','*reset-password*','*forgot-password*','*email-verification*','checkout','checkout/*','storefront/checkout','storefront/checkout/*','storefront/guest-orders','storefront/guest-orders/*','storefront/social/*') ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        // Dynamic pages contain CSRF tokens, guest carts, private data or signed links.
        $response->headers->set('Cache-Control', 'private, no-store');
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        return $response;
    }
}
