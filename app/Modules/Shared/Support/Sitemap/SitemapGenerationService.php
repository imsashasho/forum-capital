<?php

namespace App\Modules\Shared\Support\Sitemap;

use App\Modules\Constructions\Models\Construction;
use App\Modules\News\Models\News;
use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Models\Page;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\File;

class SitemapGenerationService
{
    public function generate(): array
    {
        $urls = [];
        $locales = app_supported_locales();
        $primaryLocale = (string) app_setting('content_primary_locale', config('app.fallback_locale', 'uk'));
        if (! in_array($primaryLocale, $locales, true)) {
            $primaryLocale = (string) (reset($locales) ?: config('app.fallback_locale', 'uk'));
        }
        $localeInUrlEnabled = public_locale_in_url();
        $targetLocales = $localeInUrlEnabled ? $locales : [$primaryLocale];

        foreach (Page::query()->where('is_active', true)->get() as $page) {
            // Активна сторінка без шаблону віддає 404 (PageViewController),
            // а в sitemap їй не місце — Google вважатиме карту сайту битою.
            if (! $this->pageIsRenderable($page)) {
                continue;
            }

            foreach ($targetLocales as $locale) {
                if (str_contains((string) $page->getRobotsForLocale($locale), 'noindex')) {
                    continue;
                }

                $path = $page->slug === 'home' ? '/' : '/' . $page->slug;
                $urls[] = $this->url($path, $locale, $page->updated_at, $localeInUrlEnabled);
            }
        }

        $newsItems = News::query()
            ->with('translations')
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('published_at')
                            ->where('published_at', '<=', now());
                    });
            })
            ->get();

        foreach ($newsItems as $item) {
            if (! filled($item->slug)) {
                continue;
            }

            foreach ($targetLocales as $locale) {
                $urls[] = $this->url('/news/' . $item->slug, $locale, $item->updated_at, $localeInUrlEnabled);
            }
        }

        $constructionItems = Construction::query()
            ->with('translations')
            ->where(function ($query): void {
                $query
                    ->where('status', ContentStatus::Published->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled
                            ->where('status', ContentStatus::Scheduled->value)
                            ->whereNotNull('report_date')
                            ->where('report_date', '<=', now()->toDateString());
                    });
            })
            ->get();

        foreach ($constructionItems as $item) {
            if (! filled($item->slug)) {
                continue;
            }

            foreach ($targetLocales as $locale) {
                // Публічний маршрут проєкту — /projects/{slug} (routes/web.php);
                // /constructions/{slug} на сайті не існує й віддає 404.
                $urls[] = $this->url('/projects/' . $item->slug, $locale, $item->updated_at, $localeInUrlEnabled);
            }
        }

        $xml = $this->xml(array_values(array_unique($urls, SORT_REGULAR)));
        $path = public_path('sitemap.xml');

        File::put($path, $xml);

        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'sitemap_generated_at')) {
            Setting::query()->first()?->update(['sitemap_generated_at' => now()]);
        }

        return [
            'path' => $path,
            'count' => count($urls),
        ];
    }

    /**
     * Та сама перевірка, що й у PageViewController::show: builder-сторінка
     * рендериться завжди, решта — лише коли існує її blade-шаблон.
     */
    protected function pageIsRenderable(Page $page): bool
    {
        if (PageRenderMode::fromNullable($page->render_mode) === PageRenderMode::Builder) {
            return true;
        }

        if (! $page->view_path) {
            return false;
        }

        return view()->exists(str_replace(['.blade.php', '/'], ['', '.'], $page->view_path));
    }

    protected function url(string $path, string $locale, ?Carbon $updatedAt, bool $localeInUrlEnabled): array
    {
        $loc = url($path);
        if ($localeInUrlEnabled) {
            $normalizedPath = '/' . ltrim($path, '/');
            $localizedPath = $normalizedPath === '/'
                ? '/' . $locale
                : '/' . $locale . $normalizedPath;
            $loc = url($localizedPath);
        }

        return [
            'loc' => $loc,
            'lastmod' => optional($updatedAt)->toAtomString() ?? now()->toAtomString(),
        ];
    }

    protected function xml(array $urls): string
    {
        $items = [];

        foreach ($urls as $url) {
            $loc = htmlspecialchars($url['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $lastmod = htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $items[] = "<url><loc>{$loc}</loc><lastmod>{$lastmod}</lastmod></url>";
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            . implode('', $items)
            . '</urlset>';
    }
}
