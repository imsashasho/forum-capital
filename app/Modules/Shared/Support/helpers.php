<?php

if (! function_exists('_t')) {
    function _t(string $key, array|string $replace = [], ?string $locale = null): string
    {
        if (is_string($replace)) {
            $translated = __($key, [], $locale);
            return $translated === $key ? $replace : $translated;
        }

        return __($key, $replace, $locale);
    }
}

if (! function_exists('app_settings')) {
    function app_settings(): ?\App\Modules\Settings\Models\Setting
    {
        static $cached = null;
        static $loaded = false;
        // Схема не змінюється посеред запиту, а Schema::hasTable() сам нічого
        // не кешує й щоразу шле повний SELECT по information_schema.tables.
        // Ця функція читає налаштування з кожного поля форми, кожної локалі
        // й кожного елемента повторювача — без власного кешу це перетворювалось
        // на тисячі однакових запитів за один Livewire-реквест.
        static $tableExists = null;

        if ($tableExists === null) {
            $tableExists = \Illuminate\Support\Facades\Schema::hasTable('settings');
        }

        if (! $tableExists) {
            return null;
        }

        try {
            if (app()->runningUnitTests()) {
                return \App\Modules\Settings\Models\Setting::query()->first();
            }

            if ($loaded && $cached !== null) {
                return $cached;
            }

            $cached = \App\Modules\Settings\Models\Setting::query()->first();
            $loaded = true;
        } catch (\Throwable $e) {
            $cached = null;
            $loaded = true;
        }

        return $cached;
    }
}

if (! function_exists('app_contacts')) {
    function app_contacts(): ?\App\Modules\Contacts\Models\Contact
    {
        static $cached = null;
        static $loaded = false;
        // Той самий фікс, що й у app_settings(): без свого кешу hasTable()
        // перезапускав повний SELECT по information_schema.tables щоразу,
        // коли $cached ще null (напр. поки запис не завантажено).
        static $tableExists = null;

        if ($loaded && $cached !== null) {
            return $cached;
        }

        if ($tableExists === null) {
            $tableExists = \Illuminate\Support\Facades\Schema::hasTable('contacts');
        }

        if (! $tableExists) {
            return null;
        }

        try {
            $cached = \App\Modules\Contacts\Models\Contact::query()->first();
            $loaded = true;
        } catch (\Throwable $e) {
            $cached = null;
            $loaded = true;
        }

        return $cached;
    }
}

if (! function_exists('app_setting')) {
    function app_setting(string $key, mixed $default = null): mixed
    {
        $settings = app_settings();

        if (! $settings) {
            return $default;
        }

        return data_get($settings->toArray(), $key, $default);
    }
}

if (! function_exists('app_contact_setting')) {
    function app_contact_setting(string $key, mixed $default = null): mixed
    {
        $contacts = app_contacts();

        if ($contacts) {
            $value = data_get($contacts->toArray(), $key, $default);

            if (! is_array($value)) {
                return $value;
            }

            $supportedLocales = app_supported_locales();
            $localizedKeys = array_values(array_intersect(array_keys($value), $supportedLocales));

            if ($localizedKeys === []) {
                return $value;
            }

            $locale = app()->getLocale();
            $primaryLocale = app_primary_locale();

            return $value[$locale]
                ?? $value[$primaryLocale]
                ?? collect($localizedKeys)->map(fn (string $localizedLocale) => $value[$localizedLocale] ?? null)->first(fn ($item) => filled($item))
                ?? $default;
        }

        return app_setting($key, $default);
    }
}

if (! function_exists('public_locale_in_url')) {
    function public_locale_in_url(): bool
    {
        return (bool) filter_var(app_setting('public_locale_in_url', true), FILTER_VALIDATE_BOOLEAN);
    }
}

if (! function_exists('app_supported_locales')) {
    function app_supported_locales(): array
    {
        return array_values(array_filter((array) config('app.supported_locales', [])));
    }
}

if (! function_exists('app_primary_locale')) {
    function app_primary_locale(): string
    {
        $supportedLocales = app_supported_locales();

        $configuredPrimaryLocale = app_setting('content_primary_locale');
        if (is_string($configuredPrimaryLocale) && in_array($configuredPrimaryLocale, $supportedLocales, true)) {
            return $configuredPrimaryLocale;
        }

        return $supportedLocales[0]
            ?? (string) config('app.fallback_locale', (string) config('app.locale'));
    }
}

if (! function_exists('public_localized_route')) {
    function public_localized_route(
        string $name,
        array $parameters = [],
        ?string $locale = null,
        bool $absolute = true
    ): string {
        $name = str_ends_with($name, '.localized')
            ? substr($name, 0, -10)
            : $name;

        if (public_locale_in_url()) {
            $localizedName = $name . '.localized';

            if (\Illuminate\Support\Facades\Route::has($localizedName)) {
                unset($parameters['lang']);
                $parameters['locale'] = $locale ?? app()->getLocale();

                return route($localizedName, $parameters, $absolute);
            }
        }

        unset($parameters['lang'], $parameters['locale']);

        return route($name, $parameters, $absolute);
    }
}

if (! function_exists('rich_text_external_links')) {
    /**
     * Forces links to a different host inside admin-authored rich-text HTML to
     * open in a new tab, matching the site-wide rule applied to hardcoded
     * external links (phone/email/socials/maps) in the templates. Internal
     * links (relative, or pointing at this site's own host) are left as-is.
     */
    function rich_text_external_links(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        $currentHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $links = $dom->getElementsByTagName('a');

        foreach ($links as $link) {
            $href = $link->getAttribute('href');

            if ($href === '' || str_starts_with($href, '#')) {
                continue;
            }

            $host = parse_url($href, PHP_URL_HOST);

            if ($host === null || $host === $currentHost) {
                continue;
            }

            $link->setAttribute('target', '_blank');
            $link->setAttribute('rel', 'noopener noreferrer');
        }

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        $result = '';

        foreach (iterator_to_array($wrapper->childNodes) as $child) {
            $result .= $dom->saveHTML($child);
        }

        return $result;
    }
}

if (! function_exists('versioned_asset')) {
    /**
     * asset() plus a `?v={filemtime}` cache buster.
     *
     * For static files served straight out of `public/` that are edited in
     * place and never pass through Vite — the AI agent widget is the case this
     * exists for. Without it a returning visitor keeps running the previously
     * cached copy after a deploy, which looks exactly like the deploy having
     * silently failed. Falls back to the plain url if the file is missing.
     */
    function versioned_asset(string $path): string
    {
        $version = @filemtime(public_path($path));

        return $version ? asset($path) . '?v=' . $version : asset($path);
    }
}
