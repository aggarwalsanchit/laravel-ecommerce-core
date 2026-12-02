<?php
namespace App\Services;
use App\Models\WebsiteSetting;
class MediaSettings
{
    public static function values(): array
    {
        $s = WebsiteSetting::current();
        return ['media_upload_mb'=>max(1,min(10,(int)($s->media_upload_mb ?? 10))),
            'media_quality'=>max(50,min(95,(int)($s->media_quality ?? 85))),
            'media_dimension'=>max(800,min(4096,(int)($s->media_dimension ?? 4096)))];
    }
    public static function limit(int $existing = 10240): int
    {
        $limit = min($existing, self::values()['media_upload_mb'] * 1024);
        foreach (['upload_max_filesize','post_max_size'] as $key) {
            $bytes = ini_parse_quantity((string) ini_get($key));
            if ($bytes > 0) $limit = min($limit, intdiv($bytes,1024));
        }
        return max(0,$limit);
    }
}
