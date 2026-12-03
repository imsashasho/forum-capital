<?php

namespace Tests\Unit;

use App\Modules\Pages\Models\Page;
use App\Modules\Pages\Models\PageBlock;
use App\Modules\Pages\Models\PageBlockTranslation;
use App\Modules\Pages\Filament\Resources\PageResource\Pages\EditPage;
use App\Modules\Pages\Support\PageBlocks\PageBlockEditorService;
use App\Modules\Pages\Support\PageBlocks\PageBlockLocaleResolver;
use App\Modules\Pages\Support\PageBlocks\PageBlockRenderService;
use App\Modules\Pages\Support\PageBlocks\PageBlockTransformService;
use App\Modules\Pages\Support\PageBlocks\PageBlockTypes;
use App\Modules\Pages\Support\PageBlocks\PageBlockValidationService;
use App\Modules\Settings\Models\Setting;
use App\Modules\Pages\Filament\Resources\PageResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

class PageBlockServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_transform_service_applies_type_transform_and_fallback(): void
    {
        $block = new PageBlock([
            'id' => 1,
            'type' => PageBlockTypes::RICH_TEXT,
            'position' => 0,
            'is_active' => true,
        ]);

        $block->setRelation('translations', collect([
            new PageBlockTranslation([
                'locale' => 'uk',
                'data' => [
                    'title' => 'UK title',
                    'content_html' => '<p>Safe</p><script>alert(1)</script>',
                ],
            ]),
            new PageBlockTranslation([
                'locale' => 'en',
                'data' => [],
            ]),
        ]));

        $service = app(PageBlockTransformService::class);
        $result = $service->transform($block, 'en', 'uk');

        $this->assertTrue($result['is_fallback']);
        $this->assertSame('UK title', $result['data']['title']);
        $this->assertStringContainsString('<p>Safe</p>', $result['data']['content_html']);
        $this->assertStringNotContainsString('<script>', $result['data']['content_html']);
    }

    public function test_validation_rules_per_type_work_and_documents_file_is_optional(): void
    {
        $service = app(PageBlockValidationService::class);

        $heroValidator = Validator::make(
            ['title' => null, 'subtitle' => 'x'],
            $service->translationRules(PageBlockTypes::HERO, true)
        );
        $this->assertTrue($heroValidator->fails());

        $documentsValidator = Validator::make(
            [
                'title' => 'Docs',
                'items' => [
                    ['title' => 'Doc 1', 'description' => 'Desc 1'],
                ],
            ],
            $service->translationRules(PageBlockTypes::DOCUMENTS_LIST, true)
        );

        $this->assertFalse($documentsValidator->fails());
    }

    public function test_houses_type_translation_is_optional(): void
    {
        $service = app(PageBlockValidationService::class);

        $validator = Validator::make(
            [
                'title_top' => null,
                'title_bottom' => null,
                'subtitle' => null,
                'houses' => [],
            ],
            $service->translationRules(PageBlockTypes::HOUSES_TYPE, true)
        );

        $this->assertFalse($validator->fails());
    }

    public function test_locale_resolution_uses_settings_primary_locale(): void
    {
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'content_primary_locale' => 'uk',
        ]);

        $resolver = app(PageBlockLocaleResolver::class);

        $this->assertSame('uk', $resolver->primaryLocale());
        $this->assertSame('uk', $resolver->resolveLocale('uk'));
        $this->assertSame((string) config('app.locale', 'uk'), $resolver->resolveLocale('de'));
    }

    public function test_page_resource_orders_block_locales_with_primary_first(): void
    {
        config(['app.supported_locales' => ['ro', 'uk', 'en']]);
        Setting::query()->create([
            ...Setting::defaultAttributes(),
            'content_primary_locale' => 'ro',
        ]);
        cache()->forget('app_settings_singleton');

        $expected = array_merge(
            ['ro'],
            array_values(array_filter(app_supported_locales(), fn (string $locale): bool => $locale !== 'ro'))
        );

        $this->assertSame($expected, PageResource::blockLocales());
    }

    public function test_block_editor_form_data_is_scoped_to_block_only(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-seo',
            'slug' => 'page-with-seo',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [
                'uk' => [
                    'seo_title' => 'SEO title',
                    'seo_description' => 'SEO description',
                    'canonical' => 'https://example.com/page',
                    'robots' => 'noindex,follow',
                ],
            ],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-seo',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'type' => PageBlockTypes::HERO_REPEATER,
            'label' => 'Hero block',
            'key' => 'hero-block',
            'position' => 0,
            'is_active' => true,
            'settings' => [],
        ]);

        PageBlockTranslation::query()->create([
            'page_block_id' => $block->id,
            'locale' => 'uk',
            'data' => [
                'image' => 'pages/blocks/hero-repeater/cover.jpg',
            ],
        ]);

        $data = app(PageBlockEditorService::class)->getBlockFormData($page, $block->id);

        $this->assertArrayNotHasKey('seo', $data);
        $this->assertSame($block->id, $data['id']);
        $this->assertSame(PageBlockTypes::HERO_REPEATER, $data['type']);
        $this->assertSame('Hero block', $data['label']);
        $this->assertSame('hero-block', $data['key']);
        $this->assertArrayHasKey('translations', $data);
        $this->assertArrayHasKey('uk', $data['translations']);
        $this->assertSame('pages/blocks/hero-repeater/cover.jpg', $data['translations']['uk']['image']);
        $this->assertNull($data['translations']['uk']['content_html']);
    }
    public function test_hero_repeater_editor_uses_simple_image(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-rows',
            'slug' => 'page-with-rows',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-rows',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'type' => PageBlockTypes::HERO_REPEATER,
            'label' => 'Hero block',
            'key' => 'hero-block',
            'position' => 0,
            'is_active' => true,
            'settings' => [],
        ]);

        PageBlockTranslation::query()->create([
            'page_block_id' => $block->id,
            'locale' => 'uk',
            'data' => [
                'image' => 'pages/blocks/hero-repeater/photo.jpg',
            ],
        ]);

        $data = app(PageBlockEditorService::class)->getBlockFormData($page, $block->id);

        $this->assertSame('pages/blocks/hero-repeater/photo.jpg', $data['translations']['uk']['image']);
    }
    public function test_hero_repeater_transform_returns_single_image(): void
    {
        $block = new PageBlock([
            'id' => 1,
            'type' => PageBlockTypes::HERO_REPEATER,
            'position' => 0,
            'is_active' => true,
        ]);

        $block->setRelation('translations', collect([
            new PageBlockTranslation([
                'locale' => 'uk',
                'data' => [
                    'image' => 'pages/blocks/hero-repeater/photo.jpg',
                ],
            ]),
        ]));

        $result = app(PageBlockTransformService::class)->transform($block, 'uk', 'uk');

        $this->assertSame('pages/blocks/hero-repeater/photo.jpg', $result['data']['image']);
    }
    public function test_hero_repeater_save_block_accepts_single_image_payload(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-hero-repeater',
            'slug' => 'page-with-hero-repeater',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-hero-repeater',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = app(PageBlockEditorService::class)->saveBlock($page, [
            'type' => PageBlockTypes::HERO_REPEATER,
            'label' => 'Hero block',
            'key' => 'hero-block',
            'is_active' => true,
            'translations' => [
                'uk' => [
                    'image' => 'pages/blocks/hero-repeater/photo.jpg',
                ],
            ],
        ]);

        $this->assertSame([
            'slides' => [],
            'image' => 'pages/blocks/hero-repeater/photo.jpg',
        ], $block->translationForLocale('uk')->data);
    }
    public function test_hero_repeater_accepts_single_image_paths(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-long-hero-repeater',
            'slug' => 'page-with-long-hero-repeater',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-long-hero-repeater',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = app(PageBlockEditorService::class)->saveBlock($page, [
            'type' => PageBlockTypes::HERO_REPEATER,
            'label' => 'Hero block',
            'key' => 'hero-block',
            'is_active' => true,
            'translations' => [
                'uk' => [
                    'image' => 'pages/blocks/hero-repeater/very-long-file-name-photo.jpg',
                ],
            ],
        ]);

        $this->assertSame('pages/blocks/hero-repeater/very-long-file-name-photo.jpg', $block->translationForLocale('uk')->data['image']);
    }
    public function test_save_block_mirrors_primary_locale_into_empty_locales(): void
    {
        config(['app.supported_locales' => ['uk', 'en', 'ru']]);

        $page = Page::query()->create([
            'key' => 'page-with-mirrored-block',
            'slug' => 'page-with-mirrored-block',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-mirrored-block',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = app(PageBlockEditorService::class)->saveBlock($page, [
            'type' => PageBlockTypes::HERO_REPEATER,
            'label' => 'Hero block',
            'key' => 'hero-block',
            'is_active' => true,
            'translations' => [
                'uk' => [
                    'image' => 'pages/blocks/hero-repeater/cover.jpg',
                ],
            ],
        ]);

        $this->assertSame([
            'slides' => [],
            'image' => 'pages/blocks/hero-repeater/cover.jpg',
        ], $block->translationForLocale('uk')->data);

        $this->assertSame([
            'slides' => [],
            'image' => 'pages/blocks/hero-repeater/cover.jpg',
        ], $block->translationForLocale('en')->data);

        $this->assertSame([
            'slides' => [],
            'image' => 'pages/blocks/hero-repeater/cover.jpg',
        ], $block->translationForLocale('ru')->data);
    }
    public function test_block_form_data_uses_primary_fallback_for_missing_locales(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-missing-locale',
            'slug' => 'page-with-missing-locale',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-missing-locale',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'type' => PageBlockTypes::RICH_TEXT,
            'label' => 'Rich text',
            'key' => 'rich-text',
            'position' => 0,
            'is_active' => true,
            'settings' => [],
        ]);

        PageBlockTranslation::query()->create([
            'page_block_id' => $block->id,
            'locale' => 'uk',
            'data' => [
                'title' => 'Primary title',
                'content_html' => '<p>Primary content</p>',
                'ctas' => [
                    ['text' => 'Read more', 'url' => 'https://example.com'],
                ],
            ],
        ]);

        $data = app(PageBlockEditorService::class)->getBlockFormData($page, $block->id);

        $this->assertSame('Primary title', $data['translations']['en']['title']);
        $this->assertSame('<p>Primary content</p>', $data['translations']['en']['content_html']);
        $this->assertSame([
            ['text' => 'Read more', 'url' => 'https://example.com'],
        ], $data['translations']['en']['ctas']);
    }

    public function test_empty_block_form_data_seeds_all_nested_translation_keys(): void
    {
        $data = app(PageBlockEditorService::class)->makeEmptyFormData();

        $this->assertArrayHasKey('translations', $data);

        foreach (app_supported_locales() as $locale) {
            $this->assertArrayHasKey($locale, $data['translations']);
            $this->assertArrayHasKey('content_html', $data['translations'][$locale]);
            $this->assertArrayHasKey('slides', $data['translations'][$locale]);
            $this->assertArrayHasKey('ctas', $data['translations'][$locale]);
            $this->assertArrayHasKey('houses', $data['translations'][$locale]);
        }
    }

    public function test_empty_rich_text_translation_is_hydrated_with_missing_keys(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-empty-rich-text',
            'slug' => 'page-with-empty-rich-text',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-empty-rich-text',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'type' => PageBlockTypes::RICH_TEXT,
            'label' => 'Rich text',
            'key' => 'rich-text',
            'position' => 0,
            'is_active' => true,
            'settings' => [],
        ]);

        PageBlockTranslation::query()->create([
            'page_block_id' => $block->id,
            'locale' => 'uk',
            'data' => [],
        ]);

        $data = app(PageBlockEditorService::class)->getBlockFormData($page, $block->id);

        $this->assertArrayHasKey('content_html', $data['translations']['uk']);
        $this->assertNull($data['translations']['uk']['content_html']);
        $this->assertSame([], $data['translations']['uk']['ctas']);
    }

    public function test_houses_type_transform_and_render_nested_data(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-houses',
            'slug' => 'page-with-houses',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-houses',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'type' => PageBlockTypes::HOUSES_TYPE,
            'label' => 'Houses',
            'key' => 'houses-type',
            'position' => 0,
            'is_active' => true,
            'settings' => [],
        ]);

        PageBlockTranslation::query()->create([
            'page_block_id' => $block->id,
            'locale' => 'uk',
            'data' => [
                'title_top' => 'DESIGNED FOR LIVING',
                'title_bottom' => 'BUILT FOR COMFORT',
                'subtitle' => 'Thoughtfully designed homes for modern living',
                'houses' => [
                    [
                        'title' => 'CASA RUNA',
                        'text' => 'A spacious home for the family.',
                        'image' => 'pages/houses/main.jpg',
                        'specs' => [
                            'Type' => 'B',
                            'Bedrooms' => '3+1 BR',
                        ],
                        'floor_plan_gallery' => [
                            'pages/houses/floor-plan-1.jpg',
                            'pages/houses/floor-plan-2.jpg',
                        ],
                        'interior_gallery' => [
                            'pages/houses/interior-1.jpg',
                        ],
                    ],
                ],
            ],
        ]);

        $transformed = app(PageBlockTransformService::class)->transform($block, 'uk', 'uk');
        $this->assertSame('DESIGNED FOR LIVING', $transformed['data']['title_top']);
        $this->assertSame('CASA RUNA', $transformed['data']['houses'][0]['title']);
        $this->assertSame('B', $transformed['data']['houses'][0]['specs']['Type']);
        $this->assertSame(['pages/houses/floor-plan-1.jpg', 'pages/houses/floor-plan-2.jpg'], $transformed['data']['houses'][0]['floor_plan_gallery']);

        $rendered = app(PageBlockRenderService::class)->render($page, 'uk');
        $html = implode("\n", $rendered['blocks']);

        $this->assertStringContainsString('CASA RUNA', $html);
        $this->assertStringContainsString('Floor Plan', $html);
        $this->assertStringContainsString('data-houses-popup-template="house-0-floor-plan"', $html);
    }

    public function test_edit_block_without_type_reuses_existing_type(): void
    {
        $page = Page::query()->create([
            'key' => 'page-with-existing-block',
            'slug' => 'page-with-existing-block',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-with-existing-block',
            'is_active' => true,
            'position' => 0,
        ]);

        $block = PageBlock::query()->create([
            'page_id' => $page->id,
            'type' => PageBlockTypes::HERO_REPEATER,
            'label' => 'Old label',
            'key' => null,
            'position' => 0,
            'is_active' => true,
            'settings' => [],
        ]);

        PageBlockTranslation::query()->create([
            'page_block_id' => $block->id,
            'locale' => 'uk',
            'data' => [
                'image' => 'pages/blocks/hero-repeater/old-photo.jpg',
            ],
        ]);

        $updated = app(PageBlockEditorService::class)->saveBlock($page, [
            'label' => 'New label',
            'key' => null,
            'is_active' => true,
            'settings' => [],
            'translations' => [
                'uk' => [
                    'image' => 'pages/blocks/hero-repeater/new-photo.jpg',
                ],
            ],
        ], $block->id);

        $this->assertSame(PageBlockTypes::HERO_REPEATER, $updated->type);
        $this->assertSame('New label', $updated->label);
        $this->assertSame(['slides' => [], 'image' => 'pages/blocks/hero-repeater/new-photo.jpg'], $updated->translationForLocale('uk')->data);
    }
    public function test_block_manager_modals_do_not_close_on_backdrop_or_escape(): void
    {
        $method = new \ReflectionMethod(PageResource::class, 'blockManagerActions');
        $method->setAccessible(true);

        $actions = $method->invoke(null);

        $this->assertFalse($actions[0]->isModalClosedByClickingAway());
        $this->assertFalse($actions[0]->isModalClosedByEscaping());
        $this->assertFalse($actions[1]->isModalClosedByClickingAway());
        $this->assertFalse($actions[1]->isModalClosedByEscaping());
    }

    public function test_pages_list_and_table_buttons_are_configured(): void
    {
        $admin = \App\Modules\Users\Models\User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $listPages = Livewire::actingAs($admin)->test(\App\Modules\Pages\Filament\Resources\PageResource\Pages\ListPages::class);
        $pageInstance = $listPages->instance();

        $headerMethod = new \ReflectionMethod(\App\Modules\Pages\Filament\Resources\PageResource\Pages\ListPages::class, 'getHeaderActions');
        $headerMethod->setAccessible(true);
        $headerActions = $headerMethod->invoke($pageInstance);

        $this->assertSame(['generate_sitemap', 'create'], array_map(
            fn ($action) => $action->getName(),
            $headerActions
        ));
        $this->assertSame(__('admin.pages.generate_sitemap'), $headerActions[0]->getLabel());
        $this->assertSame(__('admin.shared.create'), $headerActions[1]->getLabel());

        $table = $pageInstance->getTable();
        $actions = $table->getActions();
        $bulkActions = $table->getBulkActions();

        $this->assertCount(1, $actions);
        $this->assertSame(__('admin.shared.actions'), $actions[0]->getLabel());
        $this->assertSame(['open', 'edit', 'remove'], array_keys($actions[0]->getFlatActions()));
        $this->assertSame(__('admin.pages.open_on_site'), $actions[0]->getFlatActions()['open']->getLabel());
        $this->assertSame(__('admin.shared.edit'), $actions[0]->getFlatActions()['edit']->getLabel());
        $this->assertSame(__('admin.shared.remove'), $actions[0]->getFlatActions()['remove']->getLabel());

        $this->assertSame(['publish', 'hide', 'delete'], array_map(
            fn ($action) => $action->getName(),
            $bulkActions
        ));
        $this->assertSame(__('admin.pages.quick_publish'), $bulkActions[0]->getLabel());
        $this->assertSame(__('admin.pages.quick_hide'), $bulkActions[1]->getLabel());
    }

    public function test_add_block_form_component_action_creates_page_block(): void
    {
        $admin = \App\Modules\Users\Models\User::query()->create([
            'name' => 'Admin',
            'email' => 'admin2@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $page = Page::query()->create([
            'key' => 'page-for-add-block-action',
            'slug' => 'page-for-add-block-action',
            'title' => ['uk' => 'Page', 'en' => 'Page'],
            'seo' => [],
            'type' => 'custom',
            'is_deletable' => true,
            'view_path' => null,
            'translation_group' => 'page-for-add-block-action',
            'is_active' => true,
            'position' => 0,
        ]);

        Livewire::actingAs($admin)
            ->test(EditPage::class, ['record' => $page->getKey()])
            ->callFormComponentAction('blocks_manager', 'addBlock', data: [
                'type' => PageBlockTypes::HERO_REPEATER,
                'label' => 'New block',
                'key' => 'new-block',
                'is_active' => true,
                'translations' => [
                    'uk' => [
                        'image' => [
                            'test-file-id' => 'pages/blocks/hero-repeater/photo.jpg',
                        ],
                    ],
                ],
            ])
            ->assertHasNoFormComponentActionErrors();

        $this->assertDatabaseHas('page_blocks', [
            'page_id' => $page->id,
            'type' => PageBlockTypes::HERO_REPEATER,
            'label' => 'New block',
            'key' => 'new-block',
            'is_active' => 1,
        ]);

        $this->assertSame(
            ['slides' => [], 'image' => 'pages/blocks/hero-repeater/photo.jpg'],
            PageBlock::query()->where('page_id', $page->id)->latest('id')->firstOrFail()->translationForLocale('uk')->data
        );
    }
}

