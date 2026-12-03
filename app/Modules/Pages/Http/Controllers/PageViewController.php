<?php

namespace App\Modules\Pages\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Constructions\Models\Construction;
use App\Modules\News\Models\News;
use App\Modules\Pages\Enums\PageRenderMode;
use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Support\PageBlocks\PageBlockQueryService;
use App\Modules\Pages\Support\PageBlocks\PageBlockRenderService;
use App\Modules\Shared\Enums\ContentStatus;
use App\Modules\Shared\Support\Media\MediaCollections;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PageViewController extends Controller
{
    public function show(Request $request): View|Response
    {
        $slug = (string) ($request->route('slug') ?? 'home');
        if ($slug === '') {
            $slug = 'home';
        }

        $page = Page::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $page) {
            abort(404);
        }

        if ($slug === 'about') {
            $hasNewBlocks = $page->blocks()->whereIn('type', [
                \App\Modules\Pages\Support\PageBlocks\PageBlockTypes::ABOUT_HERO,
                \App\Modules\Pages\Support\PageBlocks\PageBlockTypes::ABOUT_GRID,
            ])->exists();

            if (! $hasNewBlocks) {
                (new \Database\Seeders\AboutPageBlocksSeeder())->run();
                $page->refresh();
            }
        } elseif ($slug === 'home') {
            $hasNewBlocks = $page->blocks()->whereIn('type', [
                \App\Modules\Pages\Support\PageBlocks\PageBlockTypes::HOME_HERO,
            ])->exists();

            if (! $hasNewBlocks) {
                (new \Database\Seeders\HomepageBlocksSeeder())->run();
                $page->refresh();
            }
        }

        $renderMode = PageRenderMode::fromNullable($page->render_mode);
        $queryService = app(PageBlockQueryService::class);

        if ($renderMode === PageRenderMode::Builder) {
            $rendered = app(PageBlockRenderService::class)->render($page, app()->getLocale());

            return response()->view('pages.block-builder', [
                'page' => $page,
                'renderedBlocks' => $rendered['blocks'],
                'showLocaleFallbackNotice' => $rendered['show_fallback_notice'],
            ]);
        }

        if (! $page->view_path) {
            abort(404);
        }

        $viewName = str_replace(['.blade.php', '/'], ['', '.'], $page->view_path);
        if (! view()->exists($viewName)) {
            abort(404);
        }

        if ($renderMode === PageRenderMode::Hybrid) {
            $preparedBlocks = $queryService->forPage($page, app()->getLocale());
            $rendered = app(PageBlockRenderService::class)->render($page, app()->getLocale(), $preparedBlocks);
            $customFields = [];

            foreach ($preparedBlocks as $block) {
                if (! is_array($block)) {
                    continue;
                }

                $type = (string) ($block['type'] ?? '');
                $key = trim((string) ($block['key'] ?? ''));
                $data = is_array($block['data'] ?? null) ? $block['data'] : [];

                if ($key !== '') {
                    $customFields[$key] = $data;
                }

                if ($type !== '' && $type !== $key) {
                    if (! array_key_exists($type, $customFields)) {
                        $customFields[$type] = $data;
                    } elseif (is_array($customFields[$type]) && array_is_list($customFields[$type])) {
                        $customFields[$type][] = $data;
                    } else {
                        $customFields[$type] = [$customFields[$type], $data];
                    }
                }
            }

            $advantagesFields = [];
            $galleryFields = [];
            $news = collect();
            $constructions = collect();

            if ($slug === 'home') {
                $extraPages = Page::query()
                    ->whereIn('slug', ['advantages', 'gallery'])
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('slug');

                $parseBlocks = function (Page $extraPage) use ($queryService): array {
                    $blocks = $queryService->forPage($extraPage, app()->getLocale());
                    $fields = [];

                    foreach ($blocks as $block) {
                        if (! is_array($block)) {
                            continue;
                        }

                        $type = (string) ($block['type'] ?? '');
                        $key = trim((string) ($block['key'] ?? ''));
                        $data = is_array($block['data'] ?? null) ? $block['data'] : [];

                        if ($key !== '') {
                            $fields[$key] = $data;
                        }

                        if ($type !== '' && $type !== $key) {
                            if (! array_key_exists($type, $fields)) {
                                $fields[$type] = $data;
                            } elseif (is_array($fields[$type]) && array_is_list($fields[$type])) {
                                $fields[$type][] = $data;
                            } else {
                                $fields[$type] = [$fields[$type], $data];
                            }
                        }
                    }

                    return $fields;
                };

                if (isset($extraPages['advantages'])) {
                    $advantagesFields = $parseBlocks($extraPages['advantages']);
                }

                if (isset($extraPages['gallery'])) {
                    $galleryFields = $parseBlocks($extraPages['gallery']);
                }

                if (class_exists(News::class)) {
                    $currentLocale = app()->getLocale();

                    $news = News::query()
                        ->with(['translations', 'media'])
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
                        ->orderByDesc('published_at')
                        ->take(3)
                        ->get()
                        ->map(function (News $newsItem) use ($currentLocale): array {
                            $translation = $newsItem->translation($currentLocale);
                            $coverUrl = $newsItem->getFirstMediaUrl(MediaCollections::NEWS_THUMBNAIL);

                            if (blank($coverUrl)) {
                                $coverUrl = optional($newsItem->getMedia(MediaCollections::NEWS_GALLERY)->first(
                                    fn ($media): bool => str_starts_with((string) $media->mime_type, 'image/')
                                ))->getUrl();
                            }

                            if (blank($coverUrl)) {
                                $coverUrl = asset('assets/images/news.jpg');
                            }

                            return [
                                'title' => $translation?->title ?? __('ui.news.untitled'),
                                'slug' => $newsItem->slug,
                                'cover_url' => $coverUrl,
                                'published_at' => $newsItem->published_at?->format('d.m.Y') ?? __('ui.news.date_fallback'),
                            ];
                        })
                        ->values();
                }

                if (class_exists(Construction::class)) {
                    $galleryCollectionName = MediaCollections::CONSTRUCTION_GALLERY;
                    $mainCollectionName = MediaCollections::CONSTRUCTION_MAIN;
                    $currentLocale = app()->getLocale();

                    $constructionsRaw = Construction::query()
                        ->with(['translations', 'media'])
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
                        // Порядок задає адмінка (поле position), а не дата звіту —
                        // інакше "змінити порядок" на головній не мало б ефекту.
                        ->orderBy('position', 'asc')
                        ->orderByRaw('report_date IS NULL, report_date DESC')
                        ->get();

                    $constructions = $constructionsRaw->map(function (Construction $report, $constructionIndex) use ($galleryCollectionName, $mainCollectionName, $currentLocale): array {
                        $reportNumber = $constructionIndex + 1;

                        $currentTranslation = $report->translations->firstWhere('locale', $currentLocale)
                            ?? $report->translations->firstWhere('locale', app_primary_locale())
                            ?? $report->translations->firstWhere('locale', config('app.fallback_locale'))
                            ?? $report->translations->firstWhere('locale', config('app.locale'));
                        $title = $currentTranslation ? $currentTranslation->title : null;
                        $caption = $title ?? 'Звіт ' . str_pad((string) $reportNumber, 2, '0', STR_PAD_LEFT);

                        $mainImageUrl = $report->getFirstMediaUrl($mainCollectionName);
                        if (blank($mainImageUrl)) {
                            $mainImageUrl = asset('assets/images/progress-default.jpg');
                        }

                        $formattedDate = $report->report_date
                            ? mb_strtoupper($report->report_date->translatedFormat('d F Y'))
                            : __('ui.progress.date_fallback');

                        $altText = $title ?? sprintf('Звіт %02d', $reportNumber);
                        $galleryImages = $report->getMedia($galleryCollectionName)->map(function ($image) {
                            return $image->getUrl();
                        })->all();

                        return [
                            'report_id' => 'report-' . $reportNumber,
                            'caption' => $caption,
                            'main_image_url' => $mainImageUrl,
                            'formatted_date' => $formattedDate,
                            'alt_text' => $altText,
                            'gallery_images' => $galleryImages,
                        ];
                    });
                }
            }

            return response()->view($viewName, [
                'page' => $page,
                'blocks' => $preparedBlocks,
                'pageBlocks' => $preparedBlocks,
                'pageBlocksByKey' => collect($preparedBlocks)->keyBy(
                    fn (array $block): string => ($block['key'] ?? '') !== '' ? (string) $block['key'] : (string) ($block['type'] ?? '')
                ),
                'customFields' => $customFields,
                'advantagesFields' => $advantagesFields,
                'galleryFields' => $galleryFields,
                'news' => $news,
                'constructions' => $constructions,
                'renderedBlocks' => $rendered['blocks'],
                'showLocaleFallbackNotice' => $rendered['show_fallback_notice'],
            ]);
        }

        return response()->view($viewName, [
            'page' => $page,
            'blocks' => [],
            'pageBlocks' => [],
            'pageBlocksByKey' => collect(),
            'customFields' => [],
            'advantagesFields' => [],
            'news' => collect(),
            'constructions' => collect(),
            'renderedBlocks' => [],
            'showLocaleFallbackNotice' => false,
        ]);
    }
}
