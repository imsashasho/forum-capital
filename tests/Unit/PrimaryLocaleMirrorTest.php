<?php

namespace Tests\Unit;

use App\Modules\Shared\Support\Forms\PrimaryLocaleMirror;
use Tests\TestCase;

class PrimaryLocaleMirrorTest extends TestCase
{
    public function test_primary_locale_value_is_copied_to_other_locales_with_locale_marker(): void
    {
        $data = [
            'translations.en.title' => null,
            'translations.ru.title' => '',
        ];

        PrimaryLocaleMirror::sync(
            'Головний заголовок',
            null,
            'uk',
            'uk',
            ['uk', 'en', 'ru'],
            fn (string $path) => $data[$path] ?? null,
            function (string $path, mixed $value) use (&$data): void {
                $data[$path] = $value;
            },
            fn (string $locale): string => 'translations.' . $locale . '.title'
        );

        $this->assertSame('Головний заголовок (EN)', $data['translations.en.title']);
        $this->assertSame('Головний заголовок (RU)', $data['translations.ru.title']);
    }

    public function test_manual_translations_are_not_overwritten(): void
    {
        $data = [
            'translations.en.title' => 'Custom EN',
        ];

        PrimaryLocaleMirror::sync(
            'Головний заголовок',
            null,
            'uk',
            'uk',
            ['uk', 'en'],
            fn (string $path) => $data[$path] ?? null,
            function (string $path, mixed $value) use (&$data): void {
                $data[$path] = $value;
            },
            fn (string $locale): string => 'translations.' . $locale . '.title'
        );

        $this->assertSame('Custom EN', $data['translations.en.title']);
    }

    public function test_previous_auto_copies_are_refreshed_or_cleared(): void
    {
        $data = [
            'translations.en.title' => 'Old title (EN)',
        ];

        PrimaryLocaleMirror::sync(
            'New title',
            'Old title',
            'uk',
            'uk',
            ['uk', 'en'],
            fn (string $path) => $data[$path] ?? null,
            function (string $path, mixed $value) use (&$data): void {
                $data[$path] = $value;
            },
            fn (string $locale): string => 'translations.' . $locale . '.title'
        );

        $this->assertSame('New title (EN)', $data['translations.en.title']);

        PrimaryLocaleMirror::sync(
            null,
            'New title',
            'uk',
            'uk',
            ['uk', 'en'],
            fn (string $path) => $data[$path] ?? null,
            function (string $path, mixed $value) use (&$data): void {
                $data[$path] = $value;
            },
            fn (string $locale): string => 'translations.' . $locale . '.title'
        );

        $this->assertNull($data['translations.en.title']);
    }

    public function test_missing_locales_are_mirrored_only_on_save_time(): void
    {
        $payload = [
            'uk' => 'Primary title',
            'en' => '',
            'ru' => null,
        ];

        $result = PrimaryLocaleMirror::mirrorMissingLocales($payload, ['uk', 'en', 'ru'], 'uk');

        $this->assertSame('Primary title', $result['en']);
        $this->assertSame('Primary title', $result['ru']);
    }

    public function test_missing_nested_values_are_filled_without_overwriting_manual_data(): void
    {
        $payload = [
            'uk' => [
                'seo_title' => 'Primary SEO',
                'seo_description' => 'Primary description',
            ],
            'en' => [
                'seo_title' => '',
                'seo_description' => 'Manual EN description',
            ],
        ];

        $result = PrimaryLocaleMirror::mirrorMissingLocales($payload, ['uk', 'en'], 'uk');

        $this->assertSame('Primary SEO', $result['en']['seo_title']);
        $this->assertSame('Manual EN description', $result['en']['seo_description']);
    }
}
