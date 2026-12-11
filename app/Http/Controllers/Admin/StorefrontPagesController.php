<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\StorefrontLayouts;
use Illuminate\Http\Request;
class StorefrontPagesController extends Controller
{
    public function index(Request $request, string $group, StorefrontLayouts $layouts)
    {
        abort_unless($request->user('admin')?->is_active && $request->user('admin')->hasRole('super_admin'),403);
        $groups=[
            'catalog'=>['Product Listing',[['Shop Left Sidebar','products.index','Original Ochaka catalog; card promotions are configured in Product Details'],['Compare','compare.index','Up to four products']]],
            'checkout'=>['Cart & Checkout',[['Cart','cart.index','Customer cart'],['Checkout','checkout.index','Requires items in cart'],['Wishlist','wishlist','Customer sign-in'],['Compare','compare.index','Shared comparison list']]],
            'account'=>['Customer Account',[['Dashboard','account','Customer sign-in'],['Addresses','addresses','Customer sign-in'],['Orders','orders.index','Customer sign-in'],['Account settings','account.settings','Customer sign-in'],['Notifications','notifications.index','Customer sign-in'],['Notification preferences','notifications.preferences','Customer sign-in'],['Track order','guest.orders','Guest recovery or tracking link']]],
            'auth'=>['Authentication',[['Login','login','Customer signed out'],['Register','register','Customer signed out'],['Forgot password','password.request','Customer signed out']]],
            'support'=>['CMS & Support',[['About us','about','Published CMS page'],['Contact us','contact','Published CMS page'],['FAQ','faqs','Published FAQs'],['404','not-found','Actual not-found response']]],
        ];
        abort_unless(isset($groups[$group]),404);[$heading,$pages]=$groups[$group];
        $available=$layouts->available($layouts->catalog()) && view()->exists('storefront.pages.cart.index');
        $providers=$group==='auth'?collect(['google','facebook'])->mapWithKeys(fn($p)=>[$p=>\App\Http\Controllers\Frontend\SocialLoginController::enabled($p)])->all():[];
        return view('management.pages.storefront-pages',compact('heading','pages','group','available','providers'));
    }
}
