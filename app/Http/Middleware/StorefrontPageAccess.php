<?php
namespace App\Http\Middleware;
use App\Services\{StorefrontPages,StorefrontLayouts};
use Closure;
use Illuminate\Http\Request;
class StorefrontPageAccess
{
    public function handle(Request $request, Closure $next)
    {
        $layouts=app(StorefrontLayouts::class);
        if (!StorefrontPages::active() || !$layouts->available($layouts->catalog())) {
            abort_unless(($request->isMethod('GET') || $request->isMethod('HEAD')) && !$request->query->has('signature'),404);
            $name=$request->route()?->getName();
            abort_if(in_array($name,['frontend.storefront.products.quick','frontend.storefront.cart.drawer','frontend.storefront.search.suggestions'],true),404);
            $legacy='frontend.'.substr((string)$name,strlen('frontend.storefront.'));
            return redirect()->to(\Illuminate\Support\Facades\Route::has($legacy)?route($legacy,$request->route()->parameters()+$request->query()):route('frontend.home'));
        }
        $response=$next($request);
        StorefrontPages::redirectResponse($response,$request);
        return $response;
    }
}
