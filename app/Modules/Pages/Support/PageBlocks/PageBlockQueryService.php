<?php

namespace App\Modules\Pages\Support\PageBlocks;

use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use Illuminate\Support\Facades\Cache;

class PageBlockQueryService
{
    public const CACHE_TTL_SECONDS = 1800;

    public function __construct(
        protected PageBlockLocaleResolver $localeResolver,
        protected PageBlockTransformService $transformService,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPage(Page $page, ?string $locale = null): array
    {
        $locale = $this->localeResolver->resolveLocale($locale);
        $cacheKey = $this->cacheKey($page->id, $locale);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($page, $locale): array {
            $primaryLocale = $this->localeResolver->primaryLocale();
            $supportedLocales = $this->localeResolver->supportedLocales();
            $requestedLocales = array_values(array_intersect(
                array_unique([$locale, $primaryLocale]),
                $supportedLocales
            ));

            $blocks = PageBlock::query()
                ->where('page_id', $page->id)
                ->where('is_active', true)
                ->orderBy('position')
                ->with([
                    'translations' => fn ($query) => $query->whereIn('locale', $requestedLocales),
                ])
                ->get();

            return $blocks
                ->map(fn (PageBlock $block): array => $this->transformService->transform($block, $locale, $primaryLocale))
                ->all();
        });
    }

    public function hasActiveBlocks(Page $page): bool
    {
        return PageBlock::query()
            ->where('page_id', $page->id)
            ->where('is_active', true)
            ->exists();
    }

    public function forgetForPage(int $pageId): void
    {
        foreach ($this->localeResolver->supportedLocales() as $locale) {
            Cache::forget($this->cacheKey($pageId, $locale));
        }
    }

    protected function cacheKey(int $pageId, string $locale): string
    {
        return "page_blocks.page_{$pageId}.locale_{$locale}";
    }
}
