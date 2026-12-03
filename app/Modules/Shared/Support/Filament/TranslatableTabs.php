<?php

namespace App\Modules\Shared\Support\Filament;

use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;

class TranslatableTabs
{
    public static function make(array $schemaByLocale, string $label = 'Translations'): Tabs
    {
        $tabs = [];

        foreach (self::supportedLocales() as $locale) {
            $tabs[] = Tab::make(strtoupper($locale))
                ->schema($schemaByLocale[$locale] ?? []);
        }

        return Tabs::make($label)->tabs($tabs)->columnSpanFull();
    }

    /**
     * Keep the primary locale first and ignore unsupported locales.
     *
     * @return array<int, string>
     */
    protected static function supportedLocales(): array
    {
        $locales = app_supported_locales();
        $primaryLocale = app_primary_locale();
        $ordered = [];

        if (in_array($primaryLocale, $locales, true)) {
            $ordered[] = $primaryLocale;
        }

        foreach ($locales as $locale) {
            if ($locale === $primaryLocale) {
                continue;
            }

            $ordered[] = $locale;
        }

        return array_values(array_unique(array_filter($ordered)));
    }
}
