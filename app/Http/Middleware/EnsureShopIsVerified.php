<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureShopIsVerified
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $vendor = Auth::guard('vendor')->user();

        if (!$vendor) {
            abort(401, 'Unauthenticated.');
        }

        if (!$vendor->is_active) {
            abort(403, 'Your account is inactive.');
        }

        $shop = $vendor->shop;

        if (
            !$shop ||
            $shop->account_status !== 'verified'
        ) {
            abort(
                403,
                'Your shop must be approved to access this feature.'
            );
        }

        return $next($request);
    }
}
