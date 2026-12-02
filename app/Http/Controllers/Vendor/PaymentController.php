<?php
namespace App\Http\Controllers\Vendor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class PaymentController extends Controller {
 public function index(Request $r){$v=$r->user('vendor');abort_unless($v && $v->is_active && $v->shop_id && $v->shop?->isVerified() && $v->can('view_orders'),403);return app(\App\Services\PaymentDirectory::class)->view($r,'vendor',(int)$v->shop_id);}
}
