<?php
namespace App\Http\Controllers;
use App\Models\Order;
use App\Services\OrderReceipt;
use Illuminate\Http\Request;
class OrderReceiptController extends Controller {
 public function download(Request $r,Order $order,OrderReceipt $receipt){
  if($r->routeIs('admin.*'))abort_unless($r->user('admin')?->is_active && $r->user('admin')->can('view_all_orders'),403);
  elseif($r->routeIs('vendor.*'))abort_unless($r->user('vendor')?->is_active && $r->user('vendor')->shop?->isVerified() && (int)$r->user('vendor')->shop_id===(int)$order->shop_id && $r->user('vendor')->can('view_orders'),404);
  elseif($r->routeIs('frontend.guest.*','frontend.storefront.guest.*'))abort_unless(\App\Http\Controllers\Frontend\GuestCheckoutController::owns($order),404);
  else abort_unless($r->user('web')?->is_active && $order->user_id!==null && (int)$order->user_id===(int)$r->user('web')->id,404);
  abort_unless(class_exists(\Dompdf\Dompdf::class),503,'PDF renderer not installed.');return $receipt->download($order);
 }
}
