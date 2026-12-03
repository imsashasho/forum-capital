<?php

namespace App\Modules\Shared\Support\Media;

use Illuminate\Support\Facades\Storage;

class BlockAssetUrl
{
    /**
     * Page-block image/video fields hold either a seeded literal public path
     * (e.g. "assets/images/about/watermark.svg") or a real admin upload stored
     * on the "public" disk (e.g. "pages/blocks/about-hero/xyz.jpg"). Resolve
     * either shape to a working URL.
     */
    public static function resolve(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return str_starts_with($path, 'assets/')
            ? asset($path)
            : Storage::url($path);
    }
}
