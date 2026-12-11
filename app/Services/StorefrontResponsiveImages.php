<?php
namespace App\Services;

use Illuminate\Support\Facades\Storage;

/** Local public media only. Originals are never modified. */
final class StorefrontResponsiveImages
{
    public const WIDTHS = [320, 640, 960, 1440, 1920];
    public const DIRECTORIES = ['products', 'variants', 'homepage-banners', 'categories'];
    public const CACHE = 'storefront-responsive/v1';

    public static function source(string $url): ?string
    {
        $base = rtrim(Storage::disk('public')->url(''), '/') . '/';
        // Also accept relative public storage URLs, but never fetch remote images.
        $pathBase = rtrim((string)parse_url($base, PHP_URL_PATH), '/') . '/';
        if (str_starts_with($url, $base)) $relative = substr($url, strlen($base));
        elseif ($pathBase !== '/' && str_starts_with($url, $pathBase)) $relative = substr($url, strlen($pathBase));
        elseif (str_starts_with($url, rtrim(asset('storage'), '/').'/')) $relative = substr($url, strlen(rtrim(asset('storage'), '/').'/'));
        else return null;
        $relative = rawurldecode($relative);
        if (!preg_match('~^(products|variants|homepage-banners|categories)/[^?#\\\\]+\.(jpe?g|png|webp)$~iD', $relative) || in_array('..', explode('/', $relative), true)) return null;
        return $relative;
    }

    public static function original(string $relative): ?string
    {
        $root = realpath(storage_path('app/public'));
        $path = realpath(storage_path('app/public/'.$relative));
        return $root && $path && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path) ? $path : null;
    }

    public static function prefix(string $relative, string $path): string
    {
        return self::CACHE.'/'.hash('sha256', $relative.'|'.filemtime($path).'|'.filesize($path));
    }

    public static function srcset(string $url): string
    {
        $relative = self::source($url);
        if (!$relative || !($path = self::original($relative))) return '';
        $prefix = self::prefix($relative, $path);
        $parts = [];
        foreach (self::WIDTHS as $width) {
            $file = $prefix.'-'.$width.'.webp';
            if (self::original($file)) $parts[] = Storage::disk('public')->url($file).' '.$width.'w';
        }
        return implode(', ', $parts);
    }
}
