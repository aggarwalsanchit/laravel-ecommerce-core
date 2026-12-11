<?php
namespace App\Services;

final class StorefrontSeo
{
    public static function indexable(bool $preview = false): bool
    {
        return !$preview && app()->environment('production') && config('storefront.indexing') && !config('release.hosted_demo')
            && request()->isMethod('GET') && self::supportedQuery() && in_array(request()->route()?->getName(), [
                'frontend.storefront.home', 'frontend.storefront.products.show', 'frontend.storefront.products.index',
                'frontend.storefront.shops.show', 'frontend.storefront.pages.show', 'frontend.storefront.about',
                'frontend.storefront.contact', 'frontend.storefront.faqs',
            ], true);
    }
    private static function supportedQuery(): bool
    {
        $query = request()->query();
        return !$query || (request()->route()?->getName() === 'frontend.storefront.products.show'
            && array_keys($query) === ['variant'] && is_string($query['variant'])
            && preg_match('/^[1-9][0-9]{0,17}$/D', $query['variant']));
    }
    public static function robots(bool $preview = false): string
    {
        return self::indexable($preview) ? 'index, follow' : 'noindex, follow';
    }
    public static function canonical(): string
    {
        return rtrim(config('app.url'), '/') . '/' . ltrim(request()->path(), '/');
    }
    public static function asset(string $path): string
    {
        return asset($path).'?v='.rawurlencode((string)config('storefront.asset_version'));
    }
}
