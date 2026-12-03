<?php

namespace App\Modules\Shared\Support\Routing;

class AdminPreviewUrl
{
    public static function make(string $routeName, ?string $slug, bool $preview = false): string
    {
        if (! filled($slug)) {
            return url('/');
        }

        return route($routeName, array_filter([
            'slug' => $slug,
            'lang' => app()->getLocale(),
            'preview' => $preview ? 1 : null,
        ], fn ($value): bool => $value !== null && $value !== ''));
    }
}
