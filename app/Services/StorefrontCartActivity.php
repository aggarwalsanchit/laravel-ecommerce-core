<?php
namespace App\Services;
use App\Models\Product;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\{DB, Cache};

class StorefrontCartActivity
{
    public function forProduct(Product $product): ?array
    {
        $settings = WebsiteSetting::current();
        if (!$settings?->show_detail_cart_activity) return null;
        $random = $settings->detail_cart_activity_mode === 'random' && app()->environment(['local','testing']);
        $mode = $random ? 'random' : 'actual';
        $key = "storefront:cart-activity:v2:{$product->shop_id}:{$product->id}:{$mode}";
        try {
            $count = Cache::remember($key, 600, function () use ($random, $product) {
                if ($random) return random_int(1, 15);
                $now = now();
                return DB::table('product_engagement_events')
                ->where('shop_id', $product->shop_id)
                ->where('product_id', $product->id)
                ->where('event', 'cart_add')
                ->where('created_at', '>=', $now->copy()->subHour())
                ->where('created_at', '<=', $now)
                ->whereNotNull('journey_id')
                ->distinct()->count('journey_id');
            });
            return $count > 0 ? ['count' => $count, 'demo' => $random] : null;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }
}
