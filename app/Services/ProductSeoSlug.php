<?php
namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProductSeoSlug
{
    public static function unique(string $name, ?int $id = null): string
    {
        $base = substr(Str::slug($name) ?: 'product', 0, 240);
        $base = rtrim($base, '-');
        $slug = $base;
        for ($i = 2; self::occupied($slug, $id); $i++) {
            $slug = $base.'-'.$i;
        }
        return $slug;
    }

    private static function occupied(string $slug, ?int $id): bool
    {
        return Product::withTrashed()->where('slug', $slug)->when($id, fn($q) => $q->where('id', '!=', $id))->exists()
            || DB::table('product_slug_aliases')->where('slug', $slug)->when($id, fn($q) => $q->where('product_id', '!=', $id))->exists();
    }

    public static function remember(Product $product): void
    {
        $old = $product->getOriginal('slug');
        if ($old && $old !== $product->slug) {
            DB::table('product_slug_aliases')->insertOrIgnore(['slug' => $old, 'product_id' => $product->id]);
        }
    }
}
