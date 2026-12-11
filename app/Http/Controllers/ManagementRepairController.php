<?php
namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\Vendor\Shop;
use App\Models\Product;
use App\Services\BusinessAlerts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class ManagementRepairController extends Controller
{
    private function shop(Request $request): Shop
    {
        $vendor = $request->user('vendor');
        abort_unless($vendor?->is_active && $vendor->shop?->isVerified(), 403);
        return $vendor->shop;
    }
    public function settings(Request $request)
    {
        $shop = $this->shop($request);
        $deliveryRules = DB::table('storefront_vendor_delivery_policies')->where('shop_id',$shop->id)->orderBy('pattern')->get();
        return view('management.pages.shop-settings', compact('shop','deliveryRules'));
    }
    public function updateSettings(Request $request)
    {
        $shop = $this->shop($request);
        $data = $request->validate([
            'shop_name'=>'required|string|max:255', 'shop_description'=>'nullable|string|max:5000',
            'shop_email'=>'nullable|email|max:255', 'shop_phone'=>'nullable|string|max:30',
            'shop_phone_code'=>'nullable|string|max:20', 'shop_whatsapp'=>'nullable|string|max:20',
            'shop_website'=>'nullable|url:http,https|max:255', 'accepts_cod'=>'required|boolean',
            'social_facebook'=>'nullable|url:http,https|max:255', 'social_instagram'=>'nullable|url:http,https|max:255',
            'social_youtube'=>'nullable|url:http,https|max:255', 'seo_title'=>'nullable|string|max:120',
            'seo_description'=>'nullable|string|max:320',
            'shop_logo'=>'nullable|image|mimes:jpeg,jpg,png,webp|max:'.\App\Services\MediaSettings::limit(2048).'|dimensions:max_width=2048,max_height=2048',
            'shop_banner'=>'nullable|image|mimes:jpeg,jpg,png,webp|max:'.\App\Services\MediaSettings::limit(4096).'|dimensions:max_width=4096,max_height=2048',
        ]);
        unset($data['shop_logo'], $data['shop_banner']);
        $created = [];
        try {
            foreach (['shop_logo'=>512, 'shop_banner'=>1920] as $field=>$width) {
                if (!$request->hasFile($field)) continue;
                $result = app(\App\Services\ImageCompressionService::class)->compress($request->file($field), 'shops/'.$shop->id.'/branding', $width);
                if (!$result['success']) throw \Illuminate\Validation\ValidationException::withMessages([$field=>$result['error']]);
                $created[] = $data[$field] = $result['path'];
            }
            DB::transaction(function () use ($shop, $data, $request) {
                $locked = Shop::whereKey($shop->id)->lockForUpdate()->firstOrFail();
                $vendor = $request->user('vendor')->fresh();
                abort_unless($locked->isVerified() && $vendor?->is_active && (int)$vendor->shop_id === (int)$locked->id && $vendor->can('manage_store_settings'), 403);
                $locked->update($data);
                $completion = \App\Http\Controllers\Vendor\VendorApprovedController::calculateCompletion($locked);
                $locked->update(['profile_completed' => $completion['percentage']]);
            });
        } catch (\Throwable $e) {
            foreach ($created as $path) \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            throw $e;
        }
        if (request()->expectsJson() && (request()->routeIs('admin.*') || request()->routeIs('vendor.*'))) return response()->json(['success'=>true,'message'=>'Shop settings saved.']); return back()->with('success','Shop settings saved.');
    }
    public function products(Request $request)
    {
        $shop = $this->shop($request);
        $products = Product::where('shop_id',$shop->id)->select('id','name','sku','stock_quantity','price','approval_status','status')->orderByDesc('id')->paginate(30);
        return view('management.pages.shop-product-report',compact('products'));
    }
    public function message(Request $request, int $id, BusinessAlerts $alerts)
    {
        $data = $request->validate(['type'=>'required|in:general,approval,suspension,verification','message'=>'required|string|max:2000']);
        $shop = Shop::findOrFail($id);
        abort_unless($shop->owner()->where('is_active',true)->exists(),422,'No active shop owner.');
        $alerts->owner($shop->id,'Admin message: '.$data['type'],$data['message']);
        return response()->json(['success'=>true,'message'=>'Message added to the shop owner notification inbox.']);
    }
    public function invitation(Request $request, int $id)
    {
        $shop = $this->shop($request);
        $staff = Vendor::where('shop_id',$shop->id)->where('is_owner',false)->where('is_active',true)->findOrFail($id);
        $status = Password::broker('vendors')->sendResetLink(['email'=>$staff->email]);
        if ($status !== Password::RESET_LINK_SENT) return back()->withErrors(['invitation'=>__($status)]);
        return back()->with('success','Password setup link sent to staff member.');
    }
    public function refreshProducts()
    {
        return response()->json(['products'=>Product::select('id','name','sku','price','stock_quantity','status','approval_status')->orderByDesc('id')->paginate(30)]);
    }
}
