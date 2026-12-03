<?php

namespace App\Modules\Pages\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Page extends Model
{
    protected $fillable = [
        'key',
        'title',
        'seo',
        'content',
        'slug',
        'render_mode',
        'is_deletable',
        'view_path',
        'translation_group',
        'is_active',
        'position',
    ];

    protected $casts = [
        'title' => 'array',
        'seo' => 'array',
        'content' => 'array',
        'is_deletable' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $page): void {
            $page->slug = Str::slug($page->slug ?: $page->key);
            $page->translation_group = $page->translation_group ?: $page->slug;
        });
    }

    public function getTitleForLocale(?string $locale = null): ?string
    {
        $locale = $this->supportedLocaleOrPrimary($locale ?? app()->getLocale());

        return $this->normalizeText(data_get($this->title, $locale))
            ?? $this->fallbackLocalizedText($this->title);
    }

    public function getSeoTitleForLocale(?string $locale = null): ?string
    {
        $locale = $this->supportedLocaleOrPrimary($locale ?? app()->getLocale());

        return $this->getSeoValueForLocale('seo_title', $locale);
    }

    public function getSeoDescriptionForLocale(?string $locale = null): ?string
    {
        $locale = $this->supportedLocaleOrPrimary($locale ?? app()->getLocale());

        return $this->getSeoValueForLocale('seo_description', $locale);
    }

    public function getCanonicalForLocale(?string $locale = null): ?string
    {
        $locale = $this->supportedLocaleOrPrimary($locale ?? app()->getLocale());

        return $this->getSeoValueForLocale('canonical', $locale);
    }

    public function getRobotsForLocale(?string $locale = null): ?string
    {
        $locale = $this->supportedLocaleOrPrimary($locale ?? app()->getLocale());

        return $this->getSeoValueForLocale('robots', $locale);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(PageBlock::class)->orderBy('position');
    }

    protected function getSeoValueForLocale(string $field, string $locale): ?string
    {
        $value = $this->normalizeText(data_get($this->seo, "$locale.$field"));

        if ($value !== null) {
            return $value;
        }

        foreach ($this->localizedFallbackLocales() as $fallbackLocale) {
            $value = $this->normalizeText(data_get($this->seo, $fallbackLocale . '.' . $field));

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  mixed  $value
     * @return array<int, string>
     */
    protected function localizedFallbackLocales(): array
    {
        $locales = array_values(array_filter([
            config('app.fallback_locale'),
            config('app.locale'),
            app_primary_locale(),
        ]));

        return array_values(array_filter(
            array_unique($locales),
            fn (mixed $locale): bool => is_string($locale) && in_array($locale, app_supported_locales(), true)
        ));
    }

    protected function supportedLocaleOrPrimary(?string $locale): string
    {
        $supportedLocales = app_supported_locales();

        if (is_string($locale) && in_array($locale, $supportedLocales, true)) {
            return $locale;
        }

        return app_primary_locale();
    }

    protected function fallbackLocalizedText(mixed $payload): ?string
    {
        foreach ($this->localizedFallbackLocales() as $locale) {
            $value = $this->normalizeText(data_get($payload, $locale));

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    protected function normalizeText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
