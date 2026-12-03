<?php

namespace App\Modules\Pages\Support\PageBlocks;

use App\Modules\Settings\Models\Setting;

class PageBlockLocaleResolver
{
    public function supportedLocales(): array
    {
        return app_supported_locales();
    }

    public function primaryLocale(): string
    {
        $default = app_primary_locale();
        $supported = $this->supportedLocales();

        $value = Setting::query()->value('content_primary_locale');
        if (! is_string($value) || ! in_array($value, $supported, true)) {
            return in_array($default, $supported, true) ? $default : ($supported[0] ?? $default);
        }

        return $value;
    }

    public function resolveLocale(?string $requestedLocale): string
    {
        $supported = $this->supportedLocales();
        $default = app_primary_locale();
        $candidate = (string) ($requestedLocale ?: $default);

        if (in_array($candidate, $supported, true)) {
            return $candidate;
        }

        return in_array($default, $supported, true) ? $default : ($supported[0] ?? $default);
    }
}
