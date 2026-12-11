<?php
namespace App\Http\Controllers\Frontend;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
class StorefrontPagesController extends Controller
{
    public function notFound() {abort(404);}
    public function contact(CmsPageController $cms) {return $cms->show('contact-us');}
    public function about(CmsPageController $cms) {return $cms->show('about-us');}
    public function settings(Request $request) {return view('storefront.pages.account.settings',['user'=>$request->user('web')]);}
    public function invoice(Request $request, Order $order)
    {
        if ($request->routeIs('frontend.storefront.guest.invoice')) abort_unless(GuestCheckoutController::owns($order),404);
        else abort_unless($order->user_id!==null && (int)$order->user_id===(int)($request->user('web')?->id),404);
        $order->loadMissing(['items','shippingAddress','billingAddress','shop','payments']);
        return response()->view('storefront.pages.orders.invoice',compact('order'))->header('Cache-Control','private, no-store');
    }
}
