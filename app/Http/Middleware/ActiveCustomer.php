<?php
namespace App\Http\Middleware;
class ActiveCustomer {
 public function handle(\Illuminate\Http\Request $r, \Closure $next){$u=$r->user('web');if($u && !$u->is_active){\Illuminate\Support\Facades\Auth::guard('web')->logout();$r->session()->invalidate();$r->session()->regenerateToken();return $r->expectsJson()?response()->json(['message'=>'Inactive account.'],403):redirect()->route('frontend.login')->withErrors(['email'=>'Inactive account.']);}app(\App\Services\PersistentCart::class)->sync($r);app(\App\Services\StorefrontWishlist::class)->sync($r);return $next($r);}
}