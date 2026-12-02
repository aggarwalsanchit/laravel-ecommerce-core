<?php

use Illuminate\Support\Facades\Storage;

if (!function_exists('getAvatar')) {
    function getAvatar($avatar)
    {
        if ($avatar && Storage::disk('public')->exists($avatar)) {
            return Storage::disk('public')->url($avatar);
        }
        return asset('dummy-avatar.webp');
    }
}
