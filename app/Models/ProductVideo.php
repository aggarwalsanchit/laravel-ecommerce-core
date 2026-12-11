<?php
// app/Models/ProductVideo.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVideo extends Model
{
    protected $fillable = [
        'product_id', 'url', 'title', 'description', 'thumbnail', 'is_main', 'sort_order'
    ];

    protected $casts = [
        'is_main' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function storefrontMedia(): ?array
    {
        $url = trim((string)$this->url);
        $parts = parse_url($url);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return null;
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';
        if (in_array($host, ['youtube.com','www.youtube.com','m.youtube.com','youtu.be','www.youtube-nocookie.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $id = $host === 'youtu.be' ? trim($path, '/') : ($query['v'] ?? (preg_match('~^/(?:embed|shorts)/([^/]+)$~', $path, $m) ? $m[1] : ''));
            if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) return ['kind'=>'youtube','url'=>'https://www.youtube-nocookie.com/embed/'.$id];
            return null;
        }
        if (preg_match('/\.(mp4|webm)$/iD', $path)) return ['kind'=>'video','url'=>$url];
        return null;
    }

    public function getEmbedUrlAttribute(): string
    {
        // Convert YouTube URL to embed format
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]+)/', $this->url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }
        return $this->url;
    }
}