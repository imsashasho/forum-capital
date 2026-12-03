<?php

namespace Tests\Feature;

use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use App\Modules\Pages\Models\PageBlockTranslation;
use App\Modules\Settings\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageBlocksRenderTest extends TestCase
{
    use RefreshDatabase;

    protected array $createdViewPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->createdViewPaths as $path) {
            if (File::exists($path)) {
                File::delete($path);
            }
        }

        parent::tearDown();
    }

    public function test_create_page_with_blocks_renders_successfully(): void
    {
        $page = $this->createPage('blocks-home');
        $this->createBlock($page, 'hero', 0, [
            'uk' => [
                'title' => 'Hero UK',
                'subtitle' => 'Subtitle UK',
            ],
            'en' => [
                'title' => 'Hero EN',
                'subtitle' => 'Subtitle EN',
            ],
        ]);

        $this->get('/uk/blocks-home')
            ->assertOk()
            ->assertSee('Hero UK');
    }

    public function test_reorder_changes_render_order(): void
    {
        $page = $this->createPage('blocks-order');

        $first = $this->createBlock($page, 'rich_text', 0, [
            'uk' => ['title' => 'First block', 'content_html' => '<p>first</p>'],
        ]);
        $second = $this->createBlock($page, 'rich_text', 1, [
            'uk' => ['title' => 'Second block', 'content_html' => '<p>second</p>'],
        ]);

        $this->get('/uk/blocks-order')->assertSeeInOrder(['First block', 'Second block']);

        $first->update(['position' => 1]);
        $second->update(['position' => 0]);

        app(\App\Modules\Pages\Support\PageBlocks\PageBlockQueryService::class)->forgetForPage($page->id);

        $this->get('/uk/blocks-order')->assertSeeInOrder(['Second block', 'First block']);
    }

    public function test_inactive_block_is_not_rendered(): void
    {
        $page = $this->createPage('blocks-active');

        $this->createBlock($page, 'rich_text', 0, [
            'uk' => ['title' => 'Visible block', 'content_html' => '<p>visible</p>'],
        ], true);

        $this->createBlock($page, 'rich_text', 1, [
            'uk' => ['title' => 'Hidden block', 'content_html' => '<p>hidden</p>'],
        ], false);

        $this->get('/uk/blocks-active')
            ->assertOk()
            ->assertSee('Visible block')
            ->assertDontSee('Hidden block');
    }

    public function test_documents_list_renders_items_and_optional_file_link(): void
    {
        Storage::disk('public')->put('pages/docs/example.pdf', 'fake');

        $page = $this->createPage('blocks-documents');
        $this->createBlock($page, 'documents_list', 0, [
            'uk' => [
                'title' => 'Документи',
                'items' => [
                    ['title' => 'Без файлу', 'description' => 'Текст опису'],
                    ['title' => 'З файлом', 'description' => 'Опис', 'file' => 'pages/docs/example.pdf'],
                ],
            ],
        ]);

        $response = $this->get('/uk/blocks-documents')
            ->assertOk()
            ->assertSee('Документи')
            ->assertSee('Без файлу')
            ->assertSee('З файлом');

        $response->assertSee('/storage/pages/docs/example.pdf');
    }

    public function test_locale_fallback_uses_primary_locale_and_shows_notice(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'content_primary_locale' => 'uk',
        ]);

        $page = $this->createPage('blocks-locale');
        $this->createBlock($page, 'hero', 0, [
            'uk' => ['title' => 'Основна мова'],
            'en' => [],
        ]);

        $this->get('/en/blocks-locale')
            ->assertOk()
            ->assertSee('Основна мова')
            ->assertSee('Content in this language has not been added yet, displaying primary language');
    }

    public function test_legacy_view_path_fallback_still_works_when_no_blocks(): void
    {
        $viewFile = resource_path('views/pages/test-legacy-page-blocks.blade.php');
        File::put($viewFile, "@extends('layouts.app')\n@section('title', 'Legacy')\n@section('content')<div>Legacy View Works</div>@endsection");
        $this->createdViewPaths[] = $viewFile;

        Page::query()->create([
            'key' => 'legacy-page',
            'slug' => 'legacy-page',
            'title' => ['uk' => 'Legacy', 'en' => 'Legacy'],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => 'pages.test-legacy-page-blocks',
            'translation_group' => 'legacy-page',
            'is_active' => true,
            'position' => 0,
        ]);

        $this->get('/uk/legacy-page')
            ->assertOk()
            ->assertSee('Legacy View Works');
    }

    protected function createPage(string $slug): Page
    {
        return Page::query()->create([
            'key' => $slug,
            'slug' => $slug,
            'title' => ['uk' => strtoupper($slug), 'en' => strtoupper($slug)],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'render_mode' => \App\Modules\Pages\Enums\PageRenderMode::Builder->value,
            'translation_group' => $slug,
            'is_active' => true,
            'position' => 0,
        ]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     */
    protected function createBlock(Page $page, string $type, int $position, array $translations, bool $isActive = true): PageBlock
    {
        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'type' => $type,
            'position' => $position,
            'is_active' => $isActive,
            'settings' => [],
        ]);

        foreach ($translations as $locale => $data) {
            PageBlockTranslation::query()->create([
                'page_block_id' => $block->id,
                'locale' => $locale,
                'data' => $data,
            ]);
        }

        return $block;
    }
}
