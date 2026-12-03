<?php

namespace App\Modules\Pages\Support\PageBlocks;

use App\Modules\Pages\Models\PageBlock;
use Illuminate\Support\Arr;

class PageBlockTransformService
{
    public function __construct(
        protected PageBlockHtmlSanitizer $htmlSanitizer,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function transform(PageBlock $block, string $locale, string $primaryLocale): array
    {
        $localized = $block->translationForLocale($locale)?->data;
        $primary = $block->translationForLocale($primaryLocale)?->data;

        $localized = is_array($localized) ? $localized : [];
        $primary = is_array($primary) ? $primary : [];

        $usePrimaryFallback = $locale !== $primaryLocale && $this->isTranslationEmpty($localized) && ! $this->isTranslationEmpty($primary);
        $data = $usePrimaryFallback ? $primary : $localized;
        $data = $this->applySharedMediaFallback($block->type, $data, $primary);

        return [
            'id' => $block->id,
            'type' => $block->type,
            'key' => $block->key,
            'position' => $block->position,
            'is_active' => $block->is_active,
            'is_fallback' => $usePrimaryFallback,
            'data' => $this->normalizeData($block->type, $data),
        ];
    }

    protected function normalizeData(string $type, array $data): array
    {
        return match ($type) {
            PageBlockTypes::HERO => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'subtitle' => trim((string) Arr::get($data, 'subtitle', '')),
                'image' => $this->nullableString(Arr::get($data, 'image')),
                'cta_text' => trim((string) Arr::get($data, 'cta_text', '')),
                'cta_url' => $this->nullableString(Arr::get($data, 'cta_url')),
                'ctas' => $this->normalizeActionItems(
                    Arr::get($data, 'ctas', []),
                    Arr::get($data, 'cta_text'),
                    Arr::get($data, 'cta_url')
                ),
            ],
            PageBlockTypes::HERO_REPEATER => [
                'slides' => collect((array) Arr::get($data, 'slides', []))
                    ->map(function (mixed $slide): array {
                        $text = is_array($slide)
                            ? trim((string) Arr::get($slide, 'text', ''))
                            : trim((string) $slide);

                        return ['text' => $text];
                    })
                    ->filter(fn (array $slide) => $slide['text'] !== '')
                    ->values()
                    ->all(),
                'image' => $this->nullableString(Arr::get($data, 'image')),
            ],
            PageBlockTypes::RICH_TEXT => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'content_html' => $this->sanitizeRichHtml(Arr::get($data, 'content_html')),
                'ctas' => $this->normalizeActionItems(Arr::get($data, 'ctas', [])),
            ],
            PageBlockTypes::ADVANTAGES_CARDS => [
                'items' => $this->normalizeItems(
                    Arr::get($data, 'items', []),
                    ['title', 'text', 'image_icon']
                ),
            ],
            PageBlockTypes::METRICS_LIST => [
                'items' => $this->normalizeItems(
                    Arr::get($data, 'items', []),
                    ['label', 'value']
                ),
            ],
            PageBlockTypes::LOCATION_MAP => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'text' => trim((string) Arr::get($data, 'text', '')),
                'embed' => $this->sanitizeMapHtml(Arr::get($data, 'embed')),
                'map_link' => $this->nullableString(Arr::get($data, 'map_link')),
                'ctas' => $this->normalizeActionItems(
                    Arr::get($data, 'ctas', []),
                    null,
                    Arr::get($data, 'map_link')
                ),
            ],
            PageBlockTypes::GALLERY => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'images' => collect((array) Arr::get($data, 'images', []))
                    ->map(fn (mixed $item) => $this->nullableString($item))
                    ->filter()
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::DOCUMENTS_LIST => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'items' => $this->normalizeItems(
                    Arr::get($data, 'items', []),
                    ['title', 'description', 'file']
                ),
            ],
            PageBlockTypes::DEVELOPER_INFO => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'text' => trim((string) Arr::get($data, 'text', '')),
                'image_logo' => $this->nullableString(Arr::get($data, 'image_logo')),
                'link' => $this->nullableString(Arr::get($data, 'link')),
                'links' => $this->normalizeActionItems(
                    Arr::get($data, 'links', []),
                    'Link',
                    Arr::get($data, 'link')
                ),
            ],
            PageBlockTypes::CONTACT_CTA => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'text' => trim((string) Arr::get($data, 'text', '')),
                'phone' => trim((string) Arr::get($data, 'phone', '')),
                'address' => trim((string) Arr::get($data, 'address', '')),
                'messengers' => $this->normalizeItems(
                    Arr::get($data, 'messengers', []),
                    ['label', 'url']
                ),
                'ctas' => $this->normalizeActionItems(Arr::get($data, 'ctas', [])),
                'form_title' => trim((string) Arr::get($data, 'form_title', '')),
            ],
            PageBlockTypes::HOUSES_TYPE => [
                'title_top' => trim((string) Arr::get($data, 'title_top', '')),
                'title_bottom' => trim((string) Arr::get($data, 'title_bottom', '')),
                'subtitle' => trim((string) Arr::get($data, 'subtitle', '')),
                'houses' => collect((array) Arr::get($data, 'houses', []))
                    ->filter(fn (mixed $house) => is_array($house))
                    ->map(function (array $house): array {
                        return [
                            'title' => trim((string) Arr::get($house, 'title', '')),
                            'text' => trim((string) Arr::get($house, 'text', '')),
                            'image' => $this->nullableString(Arr::get($house, 'image')),
                            'specs' => $this->normalizeSpecs(Arr::get($house, 'specs', [])),
                            'floor_plan_gallery' => $this->normalizeImageList(Arr::get($house, 'floor_plan_gallery', [])),
                            'interior_gallery' => $this->normalizeImageList(Arr::get($house, 'interior_gallery', [])),
                        ];
                    })
                    ->filter(fn (array $house): bool => $house['title'] !== '' || $house['text'] !== '' || $house['image'] !== null || $house['specs'] !== [] || $house['floor_plan_gallery'] !== [] || $house['interior_gallery'] !== [])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::FAQ => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'items' => $this->normalizeItems(
                    Arr::get($data, 'items', []),
                    ['question', 'answer']
                ),
            ],
            PageBlockTypes::ABOUT_HERO => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'text' => trim((string) Arr::get($data, 'text', '')),
                'video' => $this->nullableString(Arr::get($data, 'video')),
                'poster' => $this->nullableString(Arr::get($data, 'poster')),
            ],
            PageBlockTypes::ABOUT_GRID => [
                'intro_text_1' => trim((string) Arr::get($data, 'intro_text_1', '')),
                'intro_text_2' => trim((string) Arr::get($data, 'intro_text_2', '')),
                'intro_text_3' => trim((string) Arr::get($data, 'intro_text_3', '')),
                'items' => collect((array) Arr::get($data, 'items', []))
                    ->filter(fn (mixed $item) => is_array($item))
                    ->map(fn (array $item) => [
                        'type' => trim((string) Arr::get($item, 'type', 'card')),
                        'text' => trim((string) Arr::get($item, 'text', '')),
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_PRIORITIES => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'items' => collect((array) Arr::get($data, 'items', []))
                    ->filter(fn (mixed $item) => is_array($item))
                    ->map(fn (array $item) => [
                        'title' => trim((string) Arr::get($item, 'title', '')),
                        'text' => trim((string) Arr::get($item, 'text', '')),
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_EVOLUTION => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'subtitle' => trim((string) Arr::get($data, 'subtitle', '')),
                'items' => collect((array) Arr::get($data, 'items', []))
                    ->filter(fn (mixed $item) => is_array($item))
                    ->map(fn (array $item) => [
                        'year' => trim((string) Arr::get($item, 'year', '')),
                        'desc' => trim((string) Arr::get($item, 'desc', '')),
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::ABOUT_TODAY => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'text' => trim((string) Arr::get($data, 'text', '')),
            ],
            PageBlockTypes::HOME_HERO => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'subtitle' => trim((string) Arr::get($data, 'subtitle', '')),
                'image' => $this->nullableString(Arr::get($data, 'image')),
                'video' => $this->nullableString(Arr::get($data, 'video')),
                'ctas' => $this->normalizeActionItems(Arr::get($data, 'ctas', [])),
                'stats' => collect((array) Arr::get($data, 'stats', []))
                    ->filter(fn (mixed $stat) => is_array($stat))
                    ->map(fn (array $stat) => [
                        'value' => trim((string) Arr::get($stat, 'value', '')),
                        'unit' => trim((string) Arr::get($stat, 'unit', '')),
                        'label' => trim((string) Arr::get($stat, 'label', '')),
                    ])
                    ->filter(fn (array $stat) => $stat['value'] !== '' || $stat['label'] !== '')
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::HOME_PROJECTS => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'ctas' => $this->normalizeActionItems(Arr::get($data, 'ctas', [])),
            ],
            PageBlockTypes::HOME_ABOUT => [
                'title_top' => trim((string) Arr::get($data, 'title_top', '')),
                'title_bottom' => trim((string) Arr::get($data, 'title_bottom', '')),
                'text_1' => trim((string) Arr::get($data, 'text_1', '')),
                'text_2' => trim((string) Arr::get($data, 'text_2', '')),
                'image' => $this->nullableString(Arr::get($data, 'image')),
                'items' => collect((array) Arr::get($data, 'items', []))
                    ->filter(fn (mixed $item) => is_array($item))
                    ->map(fn (array $item) => [
                        'type' => trim((string) Arr::get($item, 'type', 'empty')),
                        'text' => trim((string) Arr::get($item, 'text', '')),
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::HOME_PARTNERS => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'items' => collect((array) Arr::get($data, 'items', []))
                    ->filter(fn (mixed $item) => is_array($item))
                    ->map(fn (array $item) => [
                        'image' => $this->nullableString(Arr::get($item, 'image')),
                    ])
                    ->filter(fn (array $item) => $item['image'] !== null)
                    ->values()
                    ->all(),
            ],
            PageBlockTypes::HOME_NEWS => [
                'title' => trim((string) Arr::get($data, 'title', '')),
                'ctas' => $this->normalizeActionItems(Arr::get($data, 'ctas', [])),
            ],
            default => [],
        };
    }

    /**
     * Keep media fields aligned with the primary locale while preserving localized text.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $primary
     * @return array<string, mixed>
     */
    protected function applySharedMediaFallback(string $type, array $data, array $primary): array
    {
        return match ($type) {
            PageBlockTypes::HERO, PageBlockTypes::HERO_REPEATER => array_merge($data, [
                'image' => $this->nullableString(Arr::get($data, 'image')) ?? $this->nullableString(Arr::get($primary, 'image')),
            ]),
            PageBlockTypes::GALLERY => array_merge($data, [
                'images' => $this->normalizeImageList(Arr::get($data, 'images', []))
                    ?: $this->normalizeImageList(Arr::get($primary, 'images', [])),
            ]),
            PageBlockTypes::DEVELOPER_INFO => array_merge($data, [
                'image_logo' => $this->nullableString(Arr::get($data, 'image_logo')) ?? $this->nullableString(Arr::get($primary, 'image_logo')),
            ]),
            PageBlockTypes::ADVANTAGES_CARDS => [
                ...$data,
                'items' => $this->mergeItemMedia(
                    Arr::get($data, 'items', []),
                    Arr::get($primary, 'items', []),
                    ['image_icon']
                ),
            ],
            PageBlockTypes::DOCUMENTS_LIST => [
                ...$data,
                'items' => $this->mergeItemMedia(
                    Arr::get($data, 'items', []),
                    Arr::get($primary, 'items', []),
                    ['file']
                ),
            ],
            PageBlockTypes::HOUSES_TYPE => [
                ...$data,
                'houses' => $this->mergeItemMedia(
                    Arr::get($data, 'houses', []),
                    Arr::get($primary, 'houses', []),
                    ['image', 'floor_plan_gallery', 'interior_gallery']
                ),
            ],
            PageBlockTypes::HOME_HERO => array_merge($data, [
                'image' => $this->nullableString(Arr::get($data, 'image')) ?? $this->nullableString(Arr::get($primary, 'image')),
                'video' => $this->nullableString(Arr::get($data, 'video')) ?? $this->nullableString(Arr::get($primary, 'video')),
            ]),
            PageBlockTypes::HOME_ABOUT => array_merge($data, [
                'image' => $this->nullableString(Arr::get($data, 'image')) ?? $this->nullableString(Arr::get($primary, 'image')),
            ]),
            default => $data,
        };
    }

    /**
     * @param  mixed  $items
     * @param  mixed  $sourceItems
     * @param  array<int, string>  $mediaKeys
     * @return array<int, array<string, mixed>>
     */
    protected function mergeItemMedia(mixed $items, mixed $sourceItems, array $mediaKeys): array
    {
        $items = collect(is_array($items) ? $items : [])->values();
        $sourceItems = collect(is_array($sourceItems) ? $sourceItems : [])->values();

        return $items
            ->map(function (mixed $item, int $index) use ($sourceItems, $mediaKeys): array {
                $itemData = is_array($item) ? $item : [];
                $sourceItem = is_array($sourceItems->get($index)) ? $sourceItems->get($index) : [];

                foreach ($mediaKeys as $mediaKey) {
                    if (! array_key_exists($mediaKey, $sourceItem)) {
                        continue;
                    }

                    $itemData[$mediaKey] = $sourceItem[$mediaKey];
                }

                return $itemData;
            })
            ->all();
    }

    /**
     * @param  mixed  $items
     * @return array<int, string>
     */
    protected function normalizeImageList(mixed $items): array
    {
        return collect(is_array($items) ? $items : [])
            ->map(fn (mixed $item) => $this->nullableString($item))
            ->filter()
            ->values()
            ->all();
    }

    protected function sanitizeRichHtml(mixed $html): string
    {
        return $this->htmlSanitizer->sanitize(
            is_string($html) ? $html : '',
            ['p', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'em', 'ul', 'ol', 'li', 'a', 'blockquote'],
            [
                'a' => ['href', 'target', 'rel'],
            ]
        );
    }

    protected function sanitizeMapHtml(mixed $html): string
    {
        return $this->htmlSanitizer->sanitize(
            is_string($html) ? $html : '',
            ['iframe', 'div', 'p', 'a'],
            [
                'iframe' => ['src', 'width', 'height', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy'],
                'a' => ['href', 'target', 'rel'],
            ]
        );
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

    /**
     * @param  array<int, mixed>  $items
     * @param  array<int, string>  $allowedKeys
     * @return array<int, array<string, string|null>>
     */
    protected function normalizeItems(array $items, array $allowedKeys): array
    {
        return collect($items)
            ->filter(fn (mixed $item) => is_array($item))
            ->map(function (array $item) use ($allowedKeys): array {
                $normalized = [];

                foreach ($allowedKeys as $key) {
                    $value = Arr::get($item, $key);
                    $normalized[$key] = is_string($value) ? trim($value) : null;
                }

                return $normalized;
            })
            ->filter(function (array $item): bool {
                foreach ($item as $value) {
                    if (is_string($value) && $value !== '') {
                        return true;
                    }
                }

                return false;
            })
            ->values()
            ->all();
    }

    protected function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    /**
     * @param  mixed  $specs
     * @return array<string, string>
     */
    protected function normalizeSpecs(mixed $specs): array
    {
        if (! is_array($specs)) {
            return [];
        }

        $normalized = [];

        foreach ($specs as $key => $value) {
            $specKey = trim((string) $key);
            $specValue = is_string($value) ? trim($value) : '';

            if ($specKey === '' || $specValue === '') {
                continue;
            }

            $normalized[$specKey] = $specValue;
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array{text: string, url: string}>
     */
    protected function normalizeActionItems(array $items, mixed $legacyText = null, mixed $legacyUrl = null): array
    {
        $normalized = collect($items)
            ->filter(fn (mixed $item) => is_array($item))
            ->map(function (array $item): array {
                $text = trim((string) Arr::get($item, 'text', ''));
                $url = trim((string) Arr::get($item, 'url', ''));

                return ['text' => $text, 'url' => $url];
            })
            ->filter(fn (array $item): bool => $item['text'] !== '' && $item['url'] !== '')
            ->values()
            ->all();

        if ($normalized !== []) {
            return $normalized;
        }

        $text = is_string($legacyText) ? trim($legacyText) : '';
        $url = is_string($legacyUrl) ? trim($legacyUrl) : '';
        if ($url === '') {
            return [];
        }

        return [[
            'text' => $text !== '' ? $text : 'More',
            'url' => $url,
        ]];
    }
}
