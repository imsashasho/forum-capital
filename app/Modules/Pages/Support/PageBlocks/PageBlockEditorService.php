<?php

namespace App\Modules\Pages\Support\PageBlocks;

use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use App\Modules\Pages\Models\PageBlockTranslation;
use App\Modules\Pages\Support\PageBlocks\PageBlockTypes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PageBlockEditorService
{
    public function __construct(
        protected PageBlockValidationService $validation,
        protected PageBlockLocaleResolver $localeResolver,
        protected PageBlockQueryService $queryService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getBlockFormData(Model $page, int $blockId): array
    {
        $locales = $this->localeResolver->supportedLocales();
        $primaryLocale = $this->localeResolver->primaryLocale();

        /** @var Page $page */
        $block = $page->blocks()
            ->with([
                'translations' => function ($query) use ($locales): void {
                    $query
                        ->select([
                            'id',
                            'page_block_id',
                            'locale',
                            'data',
                        ])
                        ->whereIn('locale', $locales);
                },
            ])
            ->findOrFail($blockId);

        $translations = [];
        $primaryTranslationData = $block->translations->firstWhere('locale', $primaryLocale)?->data ?? [];
        $primaryTranslationData = is_array($primaryTranslationData) ? $primaryTranslationData : [];

        foreach ($locales as $locale) {
            $translationData = $block->translations->firstWhere('locale', $locale)?->data ?? [];
            $translationData = is_array($translationData) ? $translationData : [];

            if ($locale !== $primaryLocale && $this->isTranslationEmpty($translationData) && ! $this->isTranslationEmpty($primaryTranslationData)) {
                $translationData = $primaryTranslationData;
            }

            $translations[$locale] = $this->normalizeTranslationForForm(
                $block->type,
                $translationData,
            );
        }

        return [
            'id' => $block->id,
            'type' => $block->type,
            'label' => $block->label,
            'key' => $block->key,
            'is_active' => $block->is_active,
            'settings' => $block->settings ?? [],
            'translations' => $translations,
        ];
    }

    /**
     * Build a fully hydrated blank form state for creating a new block.
     *
     * Filament/Livewire action forms can error if nested bindings are missing entirely,
     * so we seed every locale with the full set of supported translation keys.
     *
     * @return array<string, mixed>
     */
    public function makeEmptyFormData(): array
    {
        $translations = [];

        foreach ($this->localeResolver->supportedLocales() as $locale) {
            $translations[$locale] = $this->defaultTranslationState();
        }

        return [
            'id' => null,
            'type' => null,
            'label' => null,
            'key' => null,
            'is_active' => true,
            'settings' => [],
            'translations' => $translations,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveBlock(Model $page, array $data, ?int $blockId = null): PageBlock
    {
        /** @var Page $page */
        $validation = $this->validation;
        $supportedLocales = $this->localeResolver->supportedLocales();
        $primaryLocale = $this->localeResolver->primaryLocale();
        $now = now();

        $payload = $validation->sanitizeBlockPayload($data);
        if ($blockId !== null && blank($payload['type'] ?? null)) {
            /** @var PageBlock|null $existingBlock */
            $existingBlock = $page->blocks()->find($blockId);

            if ($existingBlock instanceof PageBlock) {
                $payload['type'] = $existingBlock->type;
            }
        }
        $payload = $this->normalizeIncomingPayload($payload);
        $payload['translations'] = $this->syncSharedMediaAcrossLocales(
            $payload['type'],
            is_array($payload['translations'] ?? null) ? $payload['translations'] : [],
            $primaryLocale
        );
        Validator::make($payload, $validation->blockRules())->validate();

        $primaryTranslationData = Arr::get($payload, "translations.$primaryLocale", []);
        $primaryTranslationData = is_array($primaryTranslationData) ? $primaryTranslationData : [];

        foreach ($supportedLocales as $locale) {
            $translationData = Arr::get($payload, "translations.$locale", []);
            $translationData = is_array($translationData) ? $translationData : [];

            if ($locale !== $primaryLocale && $this->isTranslationEmpty($translationData) && ! $this->isTranslationEmpty($primaryTranslationData)) {
                $translationData = $primaryTranslationData;
            }

            $payload['translations'][$locale] = $translationData;

            Validator::make(
                $translationData,
                $validation->translationRules($payload['type'], $locale === $primaryLocale),
                $validation->translationMessages($payload['type'], $locale === $primaryLocale)
            )->validate();
        }

        try {
            return DB::transaction(function () use ($page, $payload, $blockId, $supportedLocales, $now): PageBlock {
                /** @var PageBlock|null $block */
                $block = null;

                if ($blockId !== null) {
                    $block = $page->blocks()->find($blockId);
                }

                if ($block instanceof PageBlock) {
                    $block->update([
                        'type' => $payload['type'],
                        'label' => $payload['label'] ?? null,
                        'key' => $payload['key'],
                        'is_active' => $payload['is_active'],
                        'settings' => $block->settings ?? [],
                    ]);
                } else {
                    $block = PageBlock::query()->create([
                        'page_id' => (int) $page->id,
                        'type' => $payload['type'],
                        'label' => $payload['label'] ?? null,
                        'key' => $payload['key'],
                        'position' => $this->nextPosition($page),
                        'is_active' => $payload['is_active'],
                        'settings' => $payload['settings'],
                    ]);
                }

                $translationRows = [];

                foreach ($supportedLocales as $locale) {
                    $translationData = Arr::get($payload, "translations.$locale", []);
                    $translationData = is_array($translationData) ? $translationData : [];

                    $translationRows[] = [
                        'page_block_id' => (int) $block->id,
                        'locale' => $locale,
                        'data' => json_encode($translationData, JSON_UNESCAPED_UNICODE),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($translationRows !== []) {
                    PageBlockTranslation::query()->upsert(
                        $translationRows,
                        ['page_block_id', 'locale'],
                        ['data', 'updated_at']
                    );
                }

                $this->queryService->forgetForPage((int) $page->id);

                return $block->refresh()->load([
                    'translations' => function ($query) use ($supportedLocales): void {
                        $query
                            ->select([
                                'id',
                                'page_block_id',
                                'locale',
                                'data',
                            ])
                            ->whereIn('locale', $supportedLocales);
                    },
                ]);
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'translations' => [$this->friendlyThrowableMessage($exception)],
            ]);
        }
    }

    /**
     * Normalize incoming form state so validation and persistence receive the same shape.
     *
     * Filament's simple repeater submits rows as arrays with a generated key and a `text`
     * field, while our storage and validation expect a flat string list for hero repeater.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function normalizeIncomingPayload(array $payload): array
    {
        if (is_array($payload['translations'] ?? null)) {
            $payload['translations'] = $this->filterSupportedLocales($payload['translations']);
        }

        if (($payload['type'] ?? null) !== PageBlockTypes::HERO_REPEATER) {
            return $payload;
        }

        if (! is_array($payload['translations'] ?? null)) {
            return $payload;
        }

        foreach ($payload['translations'] as $locale => $translationData) {
            if (! is_array($translationData)) {
                continue;
            }

            $payload['translations'][$locale] = $this->normalizeTranslationPayloadForType(
                PageBlockTypes::HERO_REPEATER,
                $translationData
            );
        }

        return $payload;
    }

    /**
     * Keep block media shared across locales while leaving textual content localized.
     *
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    protected function syncSharedMediaAcrossLocales(string $type, array $translations, string $primaryLocale): array
    {
        $sourceTranslation = $this->sharedMediaSourceTranslation($type, $translations, $primaryLocale);

        if ($sourceTranslation === null) {
            return $translations;
        }

        foreach ($translations as $locale => $translationData) {
            if (! is_array($translationData)) {
                continue;
            }

            $translations[$locale] = $this->applySharedMediaForType($type, $translationData, $sourceTranslation);
        }

        return $translations;
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, mixed>|null
     */
    protected function sharedMediaSourceTranslation(string $type, array $translations, string $primaryLocale): ?array
    {
        $candidateLocales = array_values(array_unique(array_filter([
            $primaryLocale,
            ...array_keys($translations),
        ])));

        foreach ($candidateLocales as $locale) {
            $translationData = $translations[$locale] ?? null;

            if (! is_array($translationData)) {
                continue;
            }

            $media = $this->sharedMediaFromTranslation($type, $translationData);

            if ($media !== []) {
                return $media;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $translationData
     * @return array<string, mixed>
     */
    protected function sharedMediaFromTranslation(string $type, array $translationData): array
    {
        return match ($type) {
            PageBlockTypes::HERO, PageBlockTypes::HERO_REPEATER => [
                'image' => $this->nullableString(Arr::get($translationData, 'image')),
            ],
            PageBlockTypes::GALLERY => [
                'images' => $this->normalizeSimpleRowsForForm(Arr::get($translationData, 'images', [])),
            ],
            PageBlockTypes::DEVELOPER_INFO => [
                'image_logo' => $this->nullableString(Arr::get($translationData, 'image_logo')),
            ],
            PageBlockTypes::ADVANTAGES_CARDS => [
                'items' => collect((array) Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(function (array $item): array {
                        return [
                            'image_icon' => $this->nullableString(Arr::get($item, 'image_icon')),
                        ];
                    })
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::DOCUMENTS_LIST => [
                'items' => collect((array) Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(function (array $item): array {
                        return [
                            'file' => $this->nullableString(Arr::get($item, 'file')),
                        ];
                    })
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::HOUSES_TYPE => [
                'houses' => collect((array) Arr::get($translationData, 'houses', []))
                    ->filter(fn (mixed $house): bool => is_array($house))
                    ->map(function (array $house): array {
                        return [
                            'image' => $this->nullableString(Arr::get($house, 'image')),
                            'floor_plan_gallery' => $this->normalizeSimpleRowsForForm(Arr::get($house, 'floor_plan_gallery', [])),
                            'interior_gallery' => $this->normalizeSimpleRowsForForm(Arr::get($house, 'interior_gallery', [])),
                        ];
                    })
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::HOME_HERO => [
                'image' => $this->nullableString(Arr::get($translationData, 'image')),
                'video' => $this->nullableString(Arr::get($translationData, 'video')),
            ],
            PageBlockTypes::HOME_ABOUT => [
                'image' => $this->nullableString(Arr::get($translationData, 'image')),
                'items' => collect((array) Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(function (array $item): array {
                        return [
                            'image' => $this->nullableString(Arr::get($item, 'image')),
                        ];
                    })
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::HOME_PARTNERS => [
                'items' => collect((array) Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(function (array $item): array {
                        return [
                            'image' => $this->nullableString(Arr::get($item, 'image')),
                        ];
                    })
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_HERO => [
                'poster' => $this->nullableString(Arr::get($translationData, 'poster')),
                'video' => $this->nullableString(Arr::get($translationData, 'video')),
            ],
            PageBlockTypes::ABOUT_GRID => [
                'items' => collect((array) Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(fn (array $item): array => ['image' => $this->nullableString(Arr::get($item, 'image'))])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_PRIORITIES => [
                'items' => collect((array) Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(fn (array $item): array => ['image' => $this->nullableString(Arr::get($item, 'image'))])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_EVOLUTION => [
                'items' => collect((array) Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(fn (array $item): array => ['image' => $this->nullableString(Arr::get($item, 'image'))])
                    ->values()
                    ->all(),
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $translationData
     * @param  array<string, mixed>  $mediaSource
     * @return array<string, mixed>
     */
    protected function applySharedMediaForType(string $type, array $translationData, array $mediaSource): array
    {
        return match ($type) {
            PageBlockTypes::HERO, PageBlockTypes::HERO_REPEATER => array_merge($translationData, [
                'image' => array_key_exists('image', $mediaSource)
                    ? $mediaSource['image']
                    : Arr::get($translationData, 'image'),
            ]),
            PageBlockTypes::GALLERY => array_merge($translationData, [
                'images' => $mediaSource['images'] ?? Arr::get($translationData, 'images', []),
            ]),
            PageBlockTypes::DEVELOPER_INFO => array_merge($translationData, [
                'image_logo' => array_key_exists('image_logo', $mediaSource)
                    ? $mediaSource['image_logo']
                    : Arr::get($translationData, 'image_logo'),
            ]),
            PageBlockTypes::ADVANTAGES_CARDS => [
                ...$translationData,
                'items' => $this->mergeItemMedia(
                    $translationData,
                    $mediaSource,
                    'items',
                    ['image_icon']
                ),
            ],
            PageBlockTypes::DOCUMENTS_LIST => [
                ...$translationData,
                'items' => $this->mergeItemMedia(
                    $translationData,
                    $mediaSource,
                    'items',
                    ['file']
                ),
            ],
            PageBlockTypes::HOUSES_TYPE => [
                ...$translationData,
                'houses' => $this->mergeItemMedia(
                    $translationData,
                    $mediaSource,
                    'houses',
                    ['image', 'floor_plan_gallery', 'interior_gallery']
                ),
            ],
            PageBlockTypes::HOME_HERO => array_merge($translationData, [
                'image' => array_key_exists('image', $mediaSource) ? $mediaSource['image'] : Arr::get($translationData, 'image'),
                'video' => array_key_exists('video', $mediaSource) ? $mediaSource['video'] : Arr::get($translationData, 'video'),
            ]),
            PageBlockTypes::HOME_ABOUT => [
                ...$translationData,
                'image' => array_key_exists('image', $mediaSource) ? $mediaSource['image'] : Arr::get($translationData, 'image'),
                'items' => $this->mergeItemMedia(
                    $translationData,
                    $mediaSource,
                    'items',
                    ['image']
                ),
            ],
            PageBlockTypes::HOME_PARTNERS => [
                ...$translationData,
                'items' => $this->mergeItemMedia(
                    $translationData,
                    $mediaSource,
                    'items',
                    ['image']
                ),
            ],
            PageBlockTypes::ABOUT_HERO => array_merge($translationData, [
                'poster' => array_key_exists('poster', $mediaSource) ? $mediaSource['poster'] : Arr::get($translationData, 'poster'),
                'video' => array_key_exists('video', $mediaSource) ? $mediaSource['video'] : Arr::get($translationData, 'video'),
            ]),
            PageBlockTypes::ABOUT_GRID => [
                ...$translationData,
                'items' => $this->mergeItemMedia($translationData, $mediaSource, 'items', ['image']),
            ],
            PageBlockTypes::ABOUT_PRIORITIES => [
                ...$translationData,
                'items' => $this->mergeItemMedia($translationData, $mediaSource, 'items', ['image']),
            ],
            PageBlockTypes::ABOUT_EVOLUTION => [
                ...$translationData,
                'items' => $this->mergeItemMedia($translationData, $mediaSource, 'items', ['image']),
            ],
            default => $translationData,
        };
    }

    /**
     * @param  array<string, mixed>  $translationData
     * @param  array<string, mixed>  $mediaSource
     * @param  array<int, string>  $mediaKeys
     * @return array<int, array<string, mixed>>
     */
    protected function mergeItemMedia(array $translationData, array $mediaSource, string $itemsKey, array $mediaKeys): array
    {
        $items = collect((array) Arr::get($translationData, $itemsKey, []))->values();
        $sourceItems = collect((array) Arr::get($mediaSource, $itemsKey, []))->values();

        return $items
            ->map(function (mixed $item, int $index) use ($sourceItems, $mediaKeys): array {
                $itemData = is_array($item) ? $item : [];
                $sourceItem = is_array($sourceItems->get($index)) ? $sourceItems->get($index) : [];

                foreach ($mediaKeys as $mediaKey) {
                    if ($mediaKey === 'image' || $mediaKey === 'image_icon' || $mediaKey === 'file') {
                        if (array_key_exists($mediaKey, $sourceItem)) {
                            $itemData[$mediaKey] = $sourceItem[$mediaKey];
                        }
                        continue;
                    }

                    if (in_array($mediaKey, ['floor_plan_gallery', 'interior_gallery'], true)) {
                        if (array_key_exists($mediaKey, $sourceItem)) {
                            $itemData[$mediaKey] = $sourceItem[$mediaKey];
                        }
                    }
                }

                return $itemData;
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $translations
     * @return array<string, mixed>
     */
    protected function filterSupportedLocales(array $translations): array
    {
        $supportedLocales = $this->localeResolver->supportedLocales();

        if ($supportedLocales === []) {
            return [];
        }

        return array_intersect_key($translations, array_flip($supportedLocales));
    }

    /**
     * @param  array<string, mixed>  $translationData
     * @return array<string, mixed>
     */
    protected function normalizeTranslationPayloadForType(string $type, array $translationData): array
    {
        return match ($type) {
            PageBlockTypes::HERO_REPEATER => [
                'slides' => $this->normalizeSimpleRowsForForm(Arr::get($translationData, 'slides', [])),
                'image' => $this->nullableString(Arr::get($translationData, 'image')),
            ],
            default => $translationData,
        };
    }

    public function deleteBlock(Model $page, int $blockId): void
    {
        /** @var Page $page */
        $block = $page->blocks()->findOrFail($blockId);

        DB::transaction(function () use ($page, $block): void {
            $block->delete();
            $this->normalizePositions($page);
            $this->queryService->forgetForPage((int) $page->id);
        });
    }

    public function moveBlock(Model $page, int $blockId, int $direction): void
    {
        /** @var Page $page */
        $blocks = $page->blocks()
            ->select(['id', 'page_id', 'position'])
            ->orderBy('position')
            ->get();

        $currentIndex = $blocks->search(fn (PageBlock $block): bool => (int) $block->id === $blockId);

        if ($currentIndex === false) {
            return;
        }

        $targetIndex = $currentIndex + $direction;

        if ($targetIndex < 0 || $targetIndex >= $blocks->count()) {
            return;
        }

        DB::transaction(function () use ($blocks, $currentIndex, $targetIndex, $page): void {
            $items = $blocks->all();
            [$items[$currentIndex], $items[$targetIndex]] = [$items[$targetIndex], $items[$currentIndex]];

            foreach (array_values($items) as $position => $block) {
                PageBlock::query()
                    ->whereKey((int) $block->id)
                    ->update(['position' => $position]);
            }

            $this->queryService->forgetForPage((int) $page->id);
        });
    }

    protected function nextPosition(Model $page): int
    {
        /** @var Page $page */
        return (int) ($page->blocks()->max('position') ?? -1) + 1;
    }

    /**
     * @param  array<string, mixed>  $translationData
     * @return array<string, mixed>
     */
    protected function normalizeTranslationForForm(string $type, array $translationData): array
    {
        $normalized = match ($type) {
            PageBlockTypes::HERO => $this->withActionsFallback($translationData, 'ctas', 'cta_text', 'cta_url'),
            PageBlockTypes::HERO_REPEATER => [
                'slides' => $this->normalizeSimpleRowsForForm(Arr::get($translationData, 'slides', [])),
                'image' => $this->nullableString(Arr::get($translationData, 'image')),
            ],
            PageBlockTypes::RICH_TEXT => $this->withActionsFallback($translationData, 'ctas'),
            PageBlockTypes::LOCATION_MAP => $this->withActionsFallback($translationData, 'ctas', null, 'map_link'),
            PageBlockTypes::DEVELOPER_INFO => $this->withActionsFallback($translationData, 'links', null, 'link'),
            PageBlockTypes::CONTACT_CTA => $this->withActionsFallback($translationData, 'ctas'),
            PageBlockTypes::HOUSES_TYPE => [
                'title_top' => $this->nullableString(Arr::get($translationData, 'title_top')),
                'title_bottom' => $this->nullableString(Arr::get($translationData, 'title_bottom')),
                'subtitle' => $this->nullableString(Arr::get($translationData, 'subtitle')),
                'houses' => collect(Arr::get($translationData, 'houses', []))
                    ->filter(fn (mixed $house): bool => is_array($house))
                    ->map(function (array $house): array {
                        return [
                            'title' => $this->nullableString(Arr::get($house, 'title')),
                            'text' => $this->nullableString(Arr::get($house, 'text')),
                            'image' => $this->nullableString(Arr::get($house, 'image')),
                            'specs' => is_array(Arr::get($house, 'specs'))
                                ? Arr::get($house, 'specs')
                                : [],
                            'floor_plan_gallery' => $this->normalizeSimpleRowsForForm(Arr::get($house, 'floor_plan_gallery', [])),
                            'interior_gallery' => $this->normalizeSimpleRowsForForm(Arr::get($house, 'interior_gallery', [])),
                        ];
                    })
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::HOME_HERO => $this->withActionsFallback($translationData, 'ctas'),
            PageBlockTypes::HOME_PROJECTS => $this->withActionsFallback($translationData, 'ctas'),
            PageBlockTypes::HOME_NEWS => $this->withActionsFallback($translationData, 'ctas'),
            PageBlockTypes::ABOUT_HERO => [
                'title' => $this->nullableString(Arr::get($translationData, 'title')),
                'text' => $this->nullableString(Arr::get($translationData, 'text')),
                'poster' => $this->nullableString(Arr::get($translationData, 'poster')),
                'video' => $this->nullableString(Arr::get($translationData, 'video')),
            ],
            PageBlockTypes::ABOUT_GRID => [
                'intro_text_1' => $this->nullableString(Arr::get($translationData, 'intro_text_1')),
                'intro_text_2' => $this->nullableString(Arr::get($translationData, 'intro_text_2')),
                'intro_text_3' => $this->nullableString(Arr::get($translationData, 'intro_text_3')),
                'items' => collect(Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(fn (array $item): array => [
                        'type' => trim((string) Arr::get($item, 'type', 'card')),
                        'text' => $this->nullableString(Arr::get($item, 'text')),
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_PRIORITIES => [
                'title' => $this->nullableString(Arr::get($translationData, 'title')),
                'items' => collect(Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(fn (array $item): array => [
                        'title' => $this->nullableString(Arr::get($item, 'title')),
                        'text' => $this->nullableString(Arr::get($item, 'text')),
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_EVOLUTION => [
                'title' => $this->nullableString(Arr::get($translationData, 'title')),
                'subtitle' => $this->nullableString(Arr::get($translationData, 'subtitle')),
                'items' => collect(Arr::get($translationData, 'items', []))
                    ->filter(fn (mixed $item): bool => is_array($item))
                    ->map(fn (array $item): array => [
                        'year' => $this->nullableString(Arr::get($item, 'year')),
                        'desc' => $this->nullableString(Arr::get($item, 'desc')),
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_TODAY => [
                'title' => $this->nullableString(Arr::get($translationData, 'title')),
                'text' => $this->nullableString(Arr::get($translationData, 'text')),
            ],
            default => $translationData,
        };

        return array_replace($this->defaultTranslationState(), $normalized);
    }

    /**
     * @param  array<string, mixed>  $translationData
     * @return array<string, mixed>
     */
    protected function withActionsFallback(
        array $translationData,
        string $targetKey,
        ?string $legacyTextKey = null,
        ?string $legacyUrlKey = null
    ): array {
        $actions = Arr::get($translationData, $targetKey, []);

        if (is_array($actions) && $actions !== []) {
            return $translationData;
        }

        $legacyText = $legacyTextKey ? trim((string) Arr::get($translationData, $legacyTextKey, '')) : '';
        $legacyUrl = $legacyUrlKey ? trim((string) Arr::get($translationData, $legacyUrlKey, '')) : '';

        if ($legacyUrl === '') {
            return $translationData;
        }

        $translationData[$targetKey] = [[
            'text' => $legacyText !== '' ? $legacyText : 'More',
            'url' => $legacyUrl,
        ]];

        return $translationData;
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array<int, string>
     */
    protected function normalizeSimpleRowsForForm(mixed $rows): array
    {
        return collect(is_array($rows) ? $rows : [])
            ->map(function (mixed $row): string {
                if (is_array($row)) {
                    return trim((string) Arr::get($row, 'text', ''));
                }

                return trim((string) $row);
            })
            ->filter(fn (string $row): bool => $row !== '')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultTranslationState(): array
    {
        return [
            'title' => null,
            'subtitle' => null,
            'image' => null,
            'video' => null,
            'slides' => [],
            'content_html' => null,
            'ctas' => [],
            'items' => [],
            'stats' => [],
            'text' => null,
            'embed' => null,
            'map_link' => null,
            'images' => [],
            'image_icon' => null,
            'title_top' => null,
            'title_bottom' => null,
            'houses' => [],
            'image_logo' => null,
            'links' => [],
            'phone' => null,
            'address' => null,
            'messengers' => [],
            'form_title' => null,
        ];
    }

    protected function isTranslationEmpty(array $data): bool
    {
        if ($data === []) {
            return true;
        }

        foreach ($data as $value) {
            if (is_array($value) && ! $this->isTranslationEmpty($value)) {
                return false;
            }

            if (is_string($value) && trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    protected function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    protected function friendlyThrowableMessage(\Throwable $exception): string
    {
        $message = trim($exception->getMessage());

        return $message !== '' ? $message : __('admin.error');
    }

    protected function normalizePositions(Model $page): void
    {
        /** @var Page $page */
        $page->blocks()
            ->orderBy('position')
            ->get()
            ->values()
            ->each(function (PageBlock $block, int $position): void {
                if ((int) $block->position === $position) {
                    return;
                }

                $block->update(['position' => $position]);
            });
    }
}
