<?php
namespace App\Services;

use App\Models\{Product, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cookie, DB};
use Illuminate\Validation\ValidationException;

final class StorefrontWishlist
{
    private const COOKIE = 'sf_guest_wishlist';
    private const LIMIT = 100;

    public static function normalize(mixed $raw): array
    {
        if (!is_string($raw)) return [];
        $ids = json_decode($raw, true);
        if (!is_array($ids) || !array_is_list($ids)) return [];
        return array_slice(array_values(array_unique(array_filter($ids, fn($id) => is_int($id) && $id > 0))), 0, self::LIMIT);
    }

    public function sync(Request $request): void
    {
        if (!$request->user('web') || !$request->cookie(self::COOKIE)) return;
        $ids = self::normalize($request->cookie(self::COOKIE));
        $user = $request->user('web');
        DB::transaction(function () use ($user, $ids) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            foreach (Product::storefrontVisible()->whereIn('products.id', $ids)->pluck('products.id') as $id) {
                $user->wishlists()->firstOrCreate(['product_id' => $id]);
            }
        }, 3);
        // Saving a guest item already records engagement; merging must not double-count it.
        Cookie::queue(Cookie::forget(self::COOKIE, '/'));
    }

    public function ids(Request $request): array
    {
        if ($request->attributes->has('sf_wishlist_ids')) return $request->attributes->get('sf_wishlist_ids');
        $ids = $request->user('web')
            ? $request->user('web')->wishlists()->pluck('product_id')->map(fn($id)=>(int)$id)->all()
            : self::normalize($request->cookie(self::COOKIE));
        $request->attributes->set('sf_wishlist_ids', $ids);
        return $ids;
    }

    public function change(Request $request, int $id, bool $add): void
    {
        $product = $add ? Product::storefrontVisible()->findOrFail($id) : Product::find($id);
        if ($user = $request->user('web')) {
            $changed = DB::transaction(function () use ($user, $id, $add) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                return $add ? $user->wishlists()->firstOrCreate(['product_id'=>$id])->wasRecentlyCreated : (bool)$user->wishlists()->where('product_id',$id)->delete();
            }, 3);
        } else {
            $ids = $this->ids($request);
            $exists = in_array($id, $ids, true);
            $changed = $add !== $exists;
            if ($add && !$exists) {
                if (count($ids) >= self::LIMIT) throw ValidationException::withMessages(['wishlist'=>'Guest wishlists support 100 products. Remove a product or sign in.']);
                $ids[] = $id;
            } elseif (!$add) $ids = array_values(array_diff($ids, [$id]));
            Cookie::queue($ids ? Cookie::make(self::COOKIE, json_encode($ids, JSON_THROW_ON_ERROR), 525600, '/', null, config('session.secure'), true, false, 'lax') : Cookie::forget(self::COOKIE, '/'));
        }
        $request->attributes->remove('sf_wishlist_ids');
        if ($changed && $product) app(ProductEngagement::class)->tryRecord($product, $add?'wishlist_add':'wishlist_remove');
    }
}
