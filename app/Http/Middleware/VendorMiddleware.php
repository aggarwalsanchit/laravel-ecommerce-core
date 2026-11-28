<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VendorMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $vendor = Auth::guard('vendor')->user();

        if (!$vendor) {

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->guest(
                route('vendor.login')
            );
        }

        $shop = $vendor->shop;

        if (
            !$vendor->is_active ||
            !$shop ||
            $shop->account_status === 'suspended'
        ) {

            Auth::guard('vendor')->logout();

            $request->session()->regenerate();
            $request->session()->regenerateToken();

            $message = 'Your account or shop is inactive. Please contact support.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 403);
            }

            return redirect()
                ->route('vendor.login')
                ->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
