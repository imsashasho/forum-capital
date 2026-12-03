<?php

namespace App\Modules\Shared\Support;

class SocialIcon
{
    public static function forName(?string $name): string
    {
        $name = mb_strtolower(trim((string) $name));

        return match (true) {
            str_contains($name, 'facebook') => 'icon-facebook',
            str_contains($name, 'instagram') => 'icon-instagram',
            str_contains($name, 'youtube') => 'icon-youtube',
            str_contains($name, 'tiktok') => 'icon-tiktok',
            default => 'icon-arrow-right',
        };
    }
}
