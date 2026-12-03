<?php

namespace App\Modules\Shared\Support\Forms;

use App\Modules\Shared\Support\Routing\SlugGenerator;
use App\Modules\Shared\Support\Seo\SeoTranslationFields;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;

class TranslatableContentSchema
{
    public static function make(
        string $prefix,
        bool $withExcerpt = false,
        string $contentMode = 'rich',
        bool $withSlug = true,
        ?string $canonicalSlugPath = null,
        ?string $excerptLabel = null,
        string $operation = 'create',
    ): array {
        $locale = str($prefix)->afterLast('.')->toString();
        $primaryLocale = app_primary_locale();
        $isCreateOperation = $operation === 'create';

        $titleField = Forms\Components\TextInput::make("{$prefix}.title")
            ->label(__('admin.shared.title'))
            ->required($locale === $primaryLocale)
            ->maxLength(255);

        if ($isCreateOperation && $canonicalSlugPath !== null) {
            $titleField->live(onBlur: true);
        }

        $titleField->afterStateUpdated(function (?string $state, ?string $old, Set $set, Get $get) use ($canonicalSlugPath, $locale, $primaryLocale, $prefix, $isCreateOperation): void {
            if ($canonicalSlugPath !== null && $locale === $primaryLocale) {
                $slugger = app(SlugGenerator::class);
                $newSlug = $slugger->make($state);

                if ($newSlug) {
                    $currentSlug = $slugger->make($get($canonicalSlugPath));
                    $previousAutoSlug = $slugger->make($old);

                    if ($currentSlug === null || ($previousAutoSlug !== null && $currentSlug === $previousAutoSlug)) {
                        $set($canonicalSlugPath, $newSlug);
                    }
                }
            }
        });

        $schema = [$titleField];

        if ($withSlug) {
            $schema[] = Forms\Components\TextInput::make("{$prefix}.slug")
                ->required()
                ->maxLength(255);
        }

        if ($withExcerpt) {
            $excerptField = Forms\Components\Textarea::make("{$prefix}.excerpt")
                ->label($excerptLabel ?? __('admin.shared.excerpt'))
                ->rows(3);

            $schema[] = $excerptField;
        }

        if ($contentMode !== 'none') {
            $schema[] = match ($contentMode) {
                'html' => static::htmlEditor("{$prefix}.content"),
                default => static::visualHtmlEditor("{$prefix}.content"),
            };
        }

        $schema[] = Forms\Components\Section::make(__('admin.shared.seo'))
            ->schema(SeoTranslationFields::make($prefix, $operation))
            ->collapsed();

        return $schema;
    }

    protected static function visualHtmlEditor(string $name): Forms\Components\RichEditor
    {
        return Forms\Components\RichEditor::make($name)
            ->label(__('admin.shared.content'))
            ->columnSpanFull();
    }

    protected static function htmlEditor(string $name): Forms\Components\Textarea
    {
        return Forms\Components\Textarea::make($name)
            ->label(__('admin.shared.content_html'))
            ->rows(18)
            ->helperText(__('admin.shared.content_html_help'))
            ->columnSpanFull();
    }
}
