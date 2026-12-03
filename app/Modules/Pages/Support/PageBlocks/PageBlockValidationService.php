<?php

namespace App\Modules\Pages\Support\PageBlocks;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class PageBlockValidationService
{
    public function blockRules(): array
    {
        return [
            'type' => ['required', Rule::in(PageBlockTypes::values())],
            'label' => ['nullable', 'string', 'max:120'],
            'key' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
            'settings' => ['nullable', 'array'],
            'translations' => ['array'],
        ];
    }

    public function translationRules(string $type, bool $isPrimaryLocale): array
    {
        return match ($type) {
            PageBlockTypes::HERO => $this->heroRules($isPrimaryLocale),
            PageBlockTypes::HERO_REPEATER => $this->heroRepeaterRules($isPrimaryLocale),
            PageBlockTypes::RICH_TEXT => $this->richTextRules($isPrimaryLocale),
            PageBlockTypes::ADVANTAGES_CARDS => $this->advantagesCardsRules($isPrimaryLocale),
            PageBlockTypes::METRICS_LIST => $this->metricsListRules($isPrimaryLocale),
            PageBlockTypes::LOCATION_MAP => $this->locationMapRules($isPrimaryLocale),
            PageBlockTypes::GALLERY => $this->galleryRules($isPrimaryLocale),
            PageBlockTypes::DOCUMENTS_LIST => $this->documentsListRules($isPrimaryLocale),
            PageBlockTypes::DEVELOPER_INFO => $this->developerInfoRules($isPrimaryLocale),
            PageBlockTypes::CONTACT_CTA => $this->contactCtaRules($isPrimaryLocale),
            PageBlockTypes::HOUSES_TYPE => $this->housesTypeRules($isPrimaryLocale),
            PageBlockTypes::FAQ => $this->faqRules($isPrimaryLocale),
            PageBlockTypes::HOME_HERO => $this->homeHeroRules($isPrimaryLocale),
            PageBlockTypes::HOME_PROJECTS => $this->homeProjectsRules($isPrimaryLocale),
            PageBlockTypes::HOME_ABOUT => $this->homeAboutRules($isPrimaryLocale),
            PageBlockTypes::HOME_PARTNERS => $this->homePartnersRules($isPrimaryLocale),
            PageBlockTypes::HOME_NEWS => $this->homeNewsRules($isPrimaryLocale),
            default => [],
        };
    }

    public function translationMessages(string $type, bool $isPrimaryLocale): array
    {
        return match ($type) {
            PageBlockTypes::HERO => $this->heroMessages($isPrimaryLocale),
            PageBlockTypes::HERO_REPEATER => $this->heroRepeaterMessages($isPrimaryLocale),
            PageBlockTypes::RICH_TEXT => $this->richTextMessages($isPrimaryLocale),
            PageBlockTypes::ADVANTAGES_CARDS => $this->advantagesCardsMessages($isPrimaryLocale),
            PageBlockTypes::METRICS_LIST => $this->metricsListMessages($isPrimaryLocale),
            PageBlockTypes::LOCATION_MAP => $this->locationMapMessages($isPrimaryLocale),
            PageBlockTypes::GALLERY => $this->galleryMessages($isPrimaryLocale),
            PageBlockTypes::DOCUMENTS_LIST => $this->documentsListMessages($isPrimaryLocale),
            PageBlockTypes::DEVELOPER_INFO => $this->developerInfoMessages($isPrimaryLocale),
            PageBlockTypes::CONTACT_CTA => $this->contactCtaMessages($isPrimaryLocale),
            PageBlockTypes::HOUSES_TYPE => $this->housesTypeMessages($isPrimaryLocale),
            PageBlockTypes::FAQ => $this->faqMessages($isPrimaryLocale),
            PageBlockTypes::HOME_HERO => $this->homeHeroMessages($isPrimaryLocale),
            PageBlockTypes::HOME_PROJECTS => $this->homeProjectsMessages($isPrimaryLocale),
            PageBlockTypes::HOME_ABOUT => $this->homeAboutMessages($isPrimaryLocale),
            PageBlockTypes::HOME_PARTNERS => $this->homePartnersMessages($isPrimaryLocale),
            PageBlockTypes::HOME_NEWS => $this->homeNewsMessages($isPrimaryLocale),
            default => [],
        };
    }

    public function sanitizeBlockPayload(array $block): array
    {
        $normalized = Arr::only($block, ['id', 'type', 'label', 'key', 'is_active', 'settings', 'translations']);
        $normalized['type'] = (string) ($normalized['type'] ?? '');
        $normalized['label'] = $this->nullableTrimmed($normalized['label'] ?? null);
        $normalized['key'] = $this->nullableTrimmed($normalized['key'] ?? null);
        $normalized['is_active'] = (bool) ($normalized['is_active'] ?? true);
        $normalized['settings'] = is_array($normalized['settings'] ?? null) ? $normalized['settings'] : [];
        $normalized['translations'] = $this->filterSupportedLocales($normalized['translations'] ?? []);

        return $normalized;
    }

    /**
     * @param  mixed  $translations
     * @return array<string, mixed>
     */
    protected function filterSupportedLocales(mixed $translations): array
    {
        if (! is_array($translations)) {
            return [];
        }

        $supportedLocales = app_supported_locales();

        if ($supportedLocales === []) {
            return [];
        }

        return array_intersect_key($translations, array_flip($supportedLocales));
    }

    protected function heroRules(bool $required): array
    {
        return [
            'title' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:2048'],
            'cta_text' => ['nullable', 'string', 'max:255'],
            'cta_url' => ['nullable', 'string', 'max:2048'],
            'ctas' => ['nullable', 'array'],
            'ctas.*.text' => ['required_with:ctas.*.url', 'string', 'max:255'],
            'ctas.*.url' => ['required_with:ctas.*.text', 'string', 'max:2048'],
        ];
    }

    protected function heroRepeaterRules(bool $required): array
    {
        return [
            'image' => [$required ? 'required_without:slides' : 'nullable'],
            'slides' => [$required ? 'required_without:image' : 'nullable', 'array'],
            'slides.*' => ['required_with:slides', 'string', 'max:5000'],
        ];
    }

    protected function heroMessages(bool $required): array
    {
        return [];
    }

    protected function heroRepeaterMessages(bool $required): array
    {
        return $required
            ? [
                'image.required_without' => __('admin.pages.block_hero_repeater_required'),
                'slides.required_without' => __('admin.pages.block_hero_repeater_required'),
                'slides.required' => __('admin.pages.block_hero_repeater_required'),
                'slides.array' => __('admin.pages.block_hero_repeater_required'),
                'slides.*.required_with' => __('admin.pages.block_hero_repeater_row_required'),
            ]
            : [
                'slides.*.required_with' => __('admin.pages.block_hero_repeater_row_required'),
            ];
    }

    protected function richTextMessages(bool $required): array
    {
        return [];
    }

    protected function advantagesCardsMessages(bool $required): array
    {
        return [];
    }

    protected function metricsListMessages(bool $required): array
    {
        return [];
    }

    protected function locationMapMessages(bool $required): array
    {
        return [];
    }

    protected function galleryMessages(bool $required): array
    {
        return [];
    }

    protected function documentsListMessages(bool $required): array
    {
        return [];
    }

    protected function developerInfoMessages(bool $required): array
    {
        return [];
    }

    protected function contactCtaMessages(bool $required): array
    {
        return [];
    }

    protected function housesTypeMessages(bool $required): array
    {
        return [];
    }

    protected function faqMessages(bool $required): array
    {
        return [];
    }

    protected function richTextRules(bool $required): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'content_html' => [$required ? 'required' : 'nullable', 'string'],
            'ctas' => ['nullable', 'array'],
            'ctas.*.text' => ['required_with:ctas.*.url', 'string', 'max:255'],
            'ctas.*.url' => ['required_with:ctas.*.text', 'string', 'max:2048'],
        ];
    }

    protected function advantagesCardsRules(bool $required): array
    {
        return [
            'items' => [$required ? 'required' : 'nullable', 'array'],
            'items.*.title' => ['required_with:items.*', 'string', 'max:255'],
            'items.*.text' => ['nullable', 'string'],
            'items.*.image_icon' => ['nullable', 'string', 'max:2048'],
        ];
    }

    protected function metricsListRules(bool $required): array
    {
        return [
            'items' => [$required ? 'required' : 'nullable', 'array'],
            'items.*.label' => ['required_with:items.*', 'string', 'max:255'],
            'items.*.value' => ['required_with:items.*', 'string', 'max:255'],
        ];
    }

    protected function locationMapRules(bool $required): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'text' => ['nullable', 'string'],
            'embed' => ['nullable', 'string'],
            'map_link' => [$required ? 'required_without:embed' : 'nullable', 'string', 'max:2048'],
            'ctas' => ['nullable', 'array'],
            'ctas.*.text' => ['required_with:ctas.*.url', 'string', 'max:255'],
            'ctas.*.url' => ['required_with:ctas.*.text', 'string', 'max:2048'],
        ];
    }

    protected function galleryRules(bool $required): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'images' => [$required ? 'required' : 'nullable', 'array'],
            'images.*' => ['required_with:images', 'string', 'max:2048'],
        ];
    }

    protected function documentsListRules(bool $required): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'items' => [$required ? 'required' : 'nullable', 'array'],
            'items.*.title' => ['required_with:items.*', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.file' => ['nullable', 'string', 'max:2048'],
        ];
    }

    protected function developerInfoRules(bool $required): array
    {
        return [
            'title' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'text' => ['nullable', 'string'],
            'image_logo' => ['nullable', 'string', 'max:2048'],
            'link' => ['nullable', 'string', 'max:2048'],
            'links' => ['nullable', 'array'],
            'links.*.text' => ['required_with:links.*.url', 'string', 'max:255'],
            'links.*.url' => ['required_with:links.*.text', 'string', 'max:2048'],
        ];
    }

    protected function contactCtaRules(bool $required): array
    {
        return [
            'title' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'text' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'messengers' => ['nullable', 'array'],
            'messengers.*.label' => ['required_with:messengers.*.url', 'string', 'max:255'],
            'messengers.*.url' => ['required_with:messengers.*.label', 'string', 'max:2048'],
            'ctas' => ['nullable', 'array'],
            'ctas.*.text' => ['required_with:ctas.*.url', 'string', 'max:255'],
            'ctas.*.url' => ['required_with:ctas.*.text', 'string', 'max:2048'],
            'form_title' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function housesTypeRules(bool $required): array
    {
        return [
            'title_top' => ['nullable', 'string', 'max:255'],
            'title_bottom' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:2000'],
            'houses' => ['nullable', 'array'],
            'houses.*.title' => ['required_with:houses.*', 'string', 'max:255'],
            'houses.*.text' => ['required_with:houses.*', 'string', 'max:5000'],
            'houses.*.image' => ['required_with:houses.*', 'string', 'max:2048'],
            'houses.*.specs' => ['nullable', 'array'],
            'houses.*.specs.*' => ['nullable', 'string', 'max:255'],
            'houses.*.floor_plan_gallery' => ['nullable', 'array'],
            'houses.*.floor_plan_gallery.*' => ['nullable', 'string', 'max:2048'],
            'houses.*.interior_gallery' => ['nullable', 'array'],
            'houses.*.interior_gallery.*' => ['nullable', 'string', 'max:2048'],
        ];
    }

    protected function faqRules(bool $required): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'items' => [$required ? 'required' : 'nullable', 'array'],
            'items.*.question' => ['required_with:items.*', 'string', 'max:255'],
            'items.*.answer' => ['required_with:items.*', 'string', 'max:5000'],
        ];
    }

    protected function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    protected function homeHeroRules(bool $required): array
    {
        return [
            'title' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:2048'],
            'video' => ['nullable', 'string', 'max:2048'],
            'ctas' => ['nullable', 'array'],
            'ctas.*.text' => ['required_with:ctas.*.url', 'string', 'max:255'],
            'ctas.*.url' => ['required_with:ctas.*.text', 'string', 'max:2048'],
            'stats' => ['nullable', 'array'],
            'stats.*.value' => ['required_with:stats.*.label', 'string', 'max:255'],
            'stats.*.label' => ['required_with:stats.*.value', 'string', 'max:255'],
            'stats.*.unit' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function homeProjectsRules(bool $required): array
    {
        return [
            'title' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'ctas' => ['nullable', 'array'],
            'ctas.*.text' => ['required_with:ctas.*.url', 'string', 'max:255'],
            'ctas.*.url' => ['required_with:ctas.*.text', 'string', 'max:2048'],
        ];
    }

    protected function homeAboutRules(bool $required): array
    {
        return [
            'title_top' => ['nullable', 'string', 'max:255'],
            'title_bottom' => ['nullable', 'string', 'max:255'],
            'text' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:2048'],
            'items' => ['nullable', 'array'],
            'items.*.type' => ['nullable', 'string', 'max:50'],
            'items.*.text' => ['nullable', 'string', 'max:255'],
            'items.*.image' => ['nullable', 'string', 'max:2048'],
        ];
    }

    protected function homePartnersRules(bool $required): array
    {
        return [
            'title' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*.image' => ['required_with:items.*', 'string', 'max:2048'],
        ];
    }

    protected function homeNewsRules(bool $required): array
    {
        return [
            'title' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'ctas' => ['nullable', 'array'],
            'ctas.*.text' => ['required_with:ctas.*.url', 'string', 'max:255'],
            'ctas.*.url' => ['required_with:ctas.*.text', 'string', 'max:2048'],
        ];
    }

    protected function homeHeroMessages(bool $required): array { return []; }
    protected function homeProjectsMessages(bool $required): array { return []; }
    protected function homeAboutMessages(bool $required): array { return []; }
    protected function homePartnersMessages(bool $required): array { return []; }
    protected function homeNewsMessages(bool $required): array { return []; }
}
