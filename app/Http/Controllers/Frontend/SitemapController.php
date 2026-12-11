<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\CmsPage;
use App\Models\Vendor\Shop;

class SitemapController extends Controller
{
    private const SIZE = 1000;
    private const KINDS = ['products', 'shops', 'pages'];

    private function query(string $kind)
    {
        return match ($kind) {
            'products' => Product::storefrontVisible()->whereNotNull('slug')->where('slug', '<>', ''),
            'shops' => Shop::query()->where('account_status', 'verified')->whereNotNull('shop_slug')->where('shop_slug', '<>', ''),
            'pages' => CmsPage::query()->where('is_published', true)->whereNotNull('slug')->where('slug', '<>', ''),
        };
    }

    private function url(string $name, array $params = []): string
    {
        // Use the configured public origin, not the incoming Host header.
        $base = rtrim((string) config('app.url'), '/');
        if (config('storefront.enabled') && app()->environment('production') && config('storefront.indexing') && !config('release.hosted_demo') && str_starts_with($name, 'frontend.')) {
            $candidate = 'frontend.storefront.' . substr($name, 9);
            if (\Illuminate\Support\Facades\Route::has($candidate)) $name = $candidate;
        }
        return $base . route($name, $params, false);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function xml(string $root, iterable $urls, string $element)
    {
        $body = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $body .= '<' . $root . ' xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            $body .= '<' . $element . '><loc>' . $this->escape($url) . '</loc></' . $element . ">\n";
        }
        return response($body . '</' . $root . '>', 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }

    public function index()
    {
        $urls = [$this->url('seo.sitemap.static')];
        foreach (self::KINDS as $kind) {
            $pages = (int) ceil($this->query($kind)->count() / self::SIZE);
            abort_if(count($urls) + $pages > 50000, 503, 'Sitemap index capacity exceeded.');
            for ($page = 1; $page <= $pages; $page++) {
                $urls[] = $this->url('seo.sitemap.collection', ['kind' => $kind, 'page' => $page]);
            }
        }
        return $this->xml('sitemapindex', $urls, 'sitemap');
    }

    public function staticPages()
    {
        return $this->xml('urlset', array_map(fn ($name) => $this->url($name), ['frontend.home', 'frontend.products.index', 'frontend.faqs']), 'url');
    }

    public function collection(string $kind, string $page)
    {
        abort_unless(in_array($kind, self::KINDS, true) && preg_match('/^[1-9][0-9]{0,4}$/D', $page) && (int) $page <= 50000, 404);
        $query = $this->query($kind);
        abort_if(((int) $page - 1) * self::SIZE >= $query->count(), 404);
        $column = $kind === 'shops' ? 'shop_slug' : 'slug';
        $slugs = $query->orderBy('id')->forPage((int) $page, self::SIZE)->pluck($column);
        $urls = $slugs->map(fn ($slug) => match ($kind) {
            'products' => $this->url('frontend.products.show', ['product' => $slug]),
            'shops' => $this->url('frontend.shops.show', ['slug' => $slug]),
            'pages' => $this->url('frontend.pages.show', ['slug' => $slug]),
        });
        return $this->xml('urlset', $urls, 'url');
    }

    public function robots()
    {
        $body = "User-agent: *\nDisallow: /admin/\nDisallow: /marketplace/\nDisallow: /vendor/\nDisallow: /webhooks/\n";
        $body .= 'Sitemap: ' . $this->url('seo.sitemap.index') . "\n";
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }
}
