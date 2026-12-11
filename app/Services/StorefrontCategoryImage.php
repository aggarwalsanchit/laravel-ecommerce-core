<?php
namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\Storage;

final class StorefrontCategoryImage
{
    public static function url(Category $category): string
    {
        $disk=Storage::disk('public');
        foreach (['image'=>'categories/','thumbnail_image'=>'categories/thumbnails/','banner_image'=>'categories/banners/'] as $field=>$prefix) {
            $filename=(string)$category->{$field};
            if ($filename!=='' && basename($filename)===$filename && $disk->exists($prefix.$filename)) return $disk->url($prefix.$filename);
        }
        return asset('storefront-assets/images/storefront-placeholder.svg');
    }
}
