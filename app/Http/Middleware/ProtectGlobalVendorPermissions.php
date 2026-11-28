<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectGlobalVendorPermissions
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        abort(
            403,
            'Roles and permissions are managed by the platform.'
        );
    }
}
